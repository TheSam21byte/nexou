from app.core.errors import ProviderNotImplementedError
from app.domain.schemas import ChatRequest, SuggestRequest, SummarizeRequest


class GeminiAIProvider:
    """Adaptador reservado para Google Gemini (a implementar por E1 en fase posterior)."""

    name = "gemini"
    implemented = False

    def __init__(self, api_key: str, model: str) -> None:
        self._api_key = api_key
        self._model = model

    def is_configured(self) -> tuple[bool, str]:
        if not self._api_key.strip():
            return (
                False,
                "Proveedor 'gemini' no implementado en Fase 0 y sin GEMINI_API_KEY.",
            )
        return (
            False,
            f"Proveedor 'gemini' ({self._model}) reservado para fase posterior (no implementado en Fase 0).",
        )

    async def chat(self, payload: ChatRequest) -> str:
        raise ProviderNotImplementedError(self.name)

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        raise ProviderNotImplementedError(self.name)

    async def suggest(self, payload: SuggestRequest) -> str:
        raise ProviderNotImplementedError(self.name)
