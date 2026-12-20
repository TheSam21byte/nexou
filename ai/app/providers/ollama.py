from app.core.errors import ProviderNotImplementedError
from app.domain.schemas import ChatRequest, SuggestRequest, SummarizeRequest


class OllamaAIProvider:
    """Adaptador opcional reservado para Ollama local (no incluido en despliegue base)."""

    name = "ollama"
    implemented = False

    def __init__(self, base_url: str, model: str) -> None:
        self._base_url = base_url
        self._model = model

    def is_configured(self) -> tuple[bool, str]:
        return (
            False,
            f"Proveedor opcional 'ollama' ({self._model} en {self._base_url}) "
            "no implementado en Fase 0.",
        )

    async def chat(self, payload: ChatRequest) -> str:
        raise ProviderNotImplementedError(self.name)

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        raise ProviderNotImplementedError(self.name)

    async def suggest(self, payload: SuggestRequest) -> str:
        raise ProviderNotImplementedError(self.name)
