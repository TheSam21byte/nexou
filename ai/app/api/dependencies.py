from fastapi import Depends

from app.core.config import Settings, get_settings
from app.providers.base import AIProvider
from app.providers.factory import create_provider
from app.services.ai_service import AIService


def get_provider(settings: Settings = Depends(get_settings)) -> AIProvider:
    return create_provider(settings)


def get_ai_service(
    provider: AIProvider = Depends(get_provider),
    settings: Settings = Depends(get_settings),
) -> AIService:
    return AIService(provider=provider, settings=settings)
