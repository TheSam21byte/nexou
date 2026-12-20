from typing import Protocol

from app.domain.schemas import (
    ChatRequest,
    SuggestRequest,
    SummarizeRequest,
)


class AIProvider(Protocol):
    """Contrato común (Strategy/Adapter) para proveedores de IA."""

    name: str
    implemented: bool

    def is_configured(self) -> tuple[bool, str]:
        """Verifica configuración local sin hacer llamadas externas ni consumir cuota."""
        ...

    async def chat(self, payload: ChatRequest) -> str:
        ...

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        ...

    async def suggest(self, payload: SuggestRequest) -> str:
        ...
