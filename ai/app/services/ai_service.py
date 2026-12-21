import asyncio
import uuid

from app.core.config import Settings
from app.core.errors import (
    AIServiceError,
    InputLimitExceededError,
    ProviderExecutionError,
    ProviderTimeoutError,
)
from app.core.guardrails import evaluate_chat_guardrail
from app.domain.schemas import (
    ChatRequest,
    ChatResponse,
    SuggestRequest,
    SuggestResponse,
    SummarizeRequest,
    SummarizeResponse,
    VerifiedSource,
)
from app.providers.base import AIProvider


class AIService:
    """Orquesta validaciones de tamaño, timeouts y aislamiento de errores del proveedor."""

    def __init__(self, provider: AIProvider, settings: Settings) -> None:
        self._provider = provider
        self._settings = settings

    def _enforce_input_limit(self, total_chars: int) -> None:
        if total_chars > self._settings.ai_max_input_chars:
            raise InputLimitExceededError(self._settings.ai_max_input_chars)

    async def _run_with_timeout(self, coro):
        try:
            return await asyncio.wait_for(
                coro, timeout=self._settings.ai_request_timeout_seconds
            )
        except TimeoutError as exc:
            raise ProviderTimeoutError(
                self._settings.ai_request_timeout_seconds
            ) from exc
        except AIServiceError:
            raise
        except Exception as exc:
            raise ProviderExecutionError(
                "Error inesperado al procesar la solicitud con el proveedor de IA."
            ) from exc

    async def chat(self, payload: ChatRequest) -> ChatResponse:
        total_chars = len(payload.message) + sum(
            len(item.title) + len(item.content) for item in payload.context
        )
        self._enforce_input_limit(total_chars)

        refusal = evaluate_chat_guardrail(payload.message, locale=payload.locale)
        if refusal is not None:
            return ChatResponse(
                answer=refusal,
                provider=self._provider.name,
                sources=[],
                request_id=str(uuid.uuid4()),
                auto_publish=False,
            )

        answer = await self._run_with_timeout(self._provider.chat(payload))
        sources = [
            VerifiedSource(
                title=item.title or "Referencia de comunidad",
                reference_url=item.reference_url,
                source_type=item.source_type,
            )
            for item in payload.context
            if item.reference_url
        ]
        return ChatResponse(
            answer=answer,
            provider=self._provider.name,
            sources=sources,
            request_id=str(uuid.uuid4()),
            auto_publish=False,
        )

    async def summarize(self, payload: SummarizeRequest) -> SummarizeResponse:
        total_chars = len(payload.topic_title) + sum(
            len(post.content) for post in payload.posts
        )
        self._enforce_input_limit(total_chars)

        summary, key_points = await self._run_with_timeout(
            self._provider.summarize(payload)
        )
        return SummarizeResponse(
            summary=summary,
            key_points=key_points,
            provider=self._provider.name,
            request_id=str(uuid.uuid4()),
            auto_publish=False,
        )

    async def suggest(self, payload: SuggestRequest) -> SuggestResponse:
        total_chars = (
            len(payload.topic_title)
            + len(payload.user_goal)
            + sum(len(post.content) for post in payload.posts)
        )
        self._enforce_input_limit(total_chars)

        draft = await self._run_with_timeout(self._provider.suggest(payload))
        return SuggestResponse(
            draft=draft,
            disclaimer=(
                "Borrador generado por IA. No se publica automáticamente; "
                "el usuario debe revisarlo y enviarlo manualmente."
            ),
            provider=self._provider.name,
            request_id=str(uuid.uuid4()),
            auto_publish=False,
        )
