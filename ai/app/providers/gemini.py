import json
import logging
from typing import Any

from google import genai
from google.genai import types
from pydantic import BaseModel, Field, ValidationError

from app.core.errors import (
    ProviderExecutionError,
    ProviderNotConfiguredError,
    ProviderRateLimitError,
)
from app.core.prompts import (
    UNIVERSITY_SYSTEM_INSTRUCTION,
    build_chat_prompt,
    build_suggest_prompt,
    build_summarize_prompt,
)
from app.domain.schemas import ChatRequest, SuggestRequest, SummarizeRequest

logger = logging.getLogger(__name__)


class GeminiSummaryOutput(BaseModel):
    """Esquema estructurado para resúmenes generados por Gemini."""

    summary: str = Field(..., min_length=1, max_length=2000)
    key_points: list[str] = Field(..., min_length=1, max_length=6)


class GeminiAIProvider:
    """Adaptador oficial para Google Gemini mediante el SDK `google-genai`."""

    name = "gemini"
    implemented = True

    def __init__(
        self,
        api_key: str,
        model: str,
        client: Any | None = None,
    ) -> None:
        self._api_key = api_key.strip()
        self._model = model.strip() or "gemini-2.5-flash-lite"
        self._client = client

    def is_configured(self) -> tuple[bool, str]:
        if not self._api_key:
            return False, "GEMINI_API_KEY no está configurada."
        if not self._model:
            return False, "GEMINI_MODEL no está configurado."
        return True, f"Proveedor Gemini configurado (modelo: {self._model})."

    def _get_client(self) -> Any:
        if self._client is not None:
            return self._client
        if not self._api_key:
            raise ProviderNotConfiguredError(
                self.name, "GEMINI_API_KEY no está configurada."
            )
        self._client = genai.Client(api_key=self._api_key)
        return self._client

    def _map_api_error(self, exc: Exception) -> Exception:
        status_code = getattr(exc, "code", None) or getattr(exc, "status_code", None)
        raw_message = str(exc).lower()

        if (
            status_code == 429
            or "429" in raw_message
            or "resource_exhausted" in raw_message
            or "quota" in raw_message
            or "rate limit" in raw_message
        ):
            logger.warning("Gemini API devolvió límite de cuota/rate limit.")
            return ProviderRateLimitError()

        if (
            status_code in (401, 403)
            or "api key" in raw_message
            or "permission_denied" in raw_message
            or "unauthenticated" in raw_message
        ):
            logger.error("Error de autenticación con Gemini API (revisar GEMINI_API_KEY).")
            return ProviderExecutionError(
                "Error de autenticación con el proveedor Gemini. Verifica la configuración del servidor."
            )

        logger.error("Error al invocar Gemini API: %s", exc.__class__.__name__)
        return ProviderExecutionError(
            "No se pudo obtener respuesta del proveedor Gemini en este momento."
        )

    async def _generate_text(
        self,
        prompt: str,
        *,
        temperature: float = 0.4,
        max_output_tokens: int = 700,
        response_schema: type[BaseModel] | None = None,
    ) -> str:
        client = self._get_client()
        config_kwargs: dict[str, Any] = {
            "system_instruction": UNIVERSITY_SYSTEM_INSTRUCTION,
            "temperature": temperature,
            "max_output_tokens": max_output_tokens,
        }
        if response_schema is not None:
            config_kwargs["response_mime_type"] = "application/json"
            config_kwargs["response_schema"] = response_schema

        config = types.GenerateContentConfig(**config_kwargs)
        try:
            response = await client.aio.models.generate_content(
                model=self._model,
                contents=prompt,
                config=config,
            )
        except Exception as exc:
            raise self._map_api_error(exc) from exc

        text = (getattr(response, "text", None) or "").strip()
        if not text:
            raise ProviderExecutionError(
                "El proveedor Gemini devolvió una respuesta vacía."
            )
        return text

    async def chat(self, payload: ChatRequest) -> str:
        prompt = build_chat_prompt(payload)
        return await self._generate_text(
            prompt, temperature=0.4, max_output_tokens=700
        )

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        prompt = build_summarize_prompt(payload)
        raw = await self._generate_text(
            prompt,
            temperature=0.2,
            max_output_tokens=600,
            response_schema=GeminiSummaryOutput,
        )
        try:
            parsed = GeminiSummaryOutput.model_validate(json.loads(raw))
        except (json.JSONDecodeError, ValidationError) as exc:
            logger.warning("Gemini devolvió un formato no JSON en summarize; aplicando fallback controlado.")
            raise ProviderExecutionError(
                "La respuesta estructurada de resumen no pudo validarse."
            ) from exc
        cleaned_points = [point.strip() for point in parsed.key_points if point.strip()]
        if not cleaned_points:
            cleaned_points = ["Revisión humana recomendada sobre los aportes del hilo."]
        return parsed.summary.strip(), cleaned_points

    async def suggest(self, payload: SuggestRequest) -> str:
        prompt = build_suggest_prompt(payload)
        return await self._generate_text(
            prompt, temperature=0.5, max_output_tokens=600
        )
