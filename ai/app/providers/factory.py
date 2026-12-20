from app.core.config import Settings
from app.providers.base import AIProvider
from app.providers.gemini import GeminiAIProvider
from app.providers.mock import MockAIProvider
from app.providers.ollama import OllamaAIProvider


def create_provider(settings: Settings) -> AIProvider:
    """Factoría configurable de proveedores IA."""
    if settings.ai_provider == "mock":
        return MockAIProvider()
    if settings.ai_provider == "gemini":
        return GeminiAIProvider(
            api_key=settings.gemini_api_key,
            model=settings.gemini_model,
        )
    if settings.ai_provider == "ollama":
        return OllamaAIProvider(
            base_url=settings.ollama_base_url,
            model=settings.ollama_model,
        )
    return MockAIProvider()
