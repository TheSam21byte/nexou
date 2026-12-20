from fastapi import APIRouter, Depends, Response, status

from app.api.dependencies import get_provider
from app.core.config import Settings, get_settings
from app.domain.schemas import HealthResponse, ReadinessResponse
from app.providers.base import AIProvider

router = APIRouter(tags=["health"])


@router.get("/health", response_model=HealthResponse)
async def health(settings: Settings = Depends(get_settings)) -> HealthResponse:
    """Liveness check: confirma que el proceso responde sin invocar modelos ni cuota."""
    return HealthResponse(
        status="ok",
        service="nexou-ai",
        app_name=settings.app_name,
        provider=settings.ai_provider,
    )


@router.get("/health/ready", response_model=ReadinessResponse)
async def health_ready(
    response: Response,
    settings: Settings = Depends(get_settings),
    provider: AIProvider = Depends(get_provider),
) -> ReadinessResponse:
    """Readiness check: valida token interno y configuración del proveedor sin llamar APIs externas."""
    internal_auth_ok = bool(settings.ai_internal_token.strip())
    provider_ok, provider_details = provider.is_configured()
    is_ready = internal_auth_ok and provider.implemented and provider_ok

    if not is_ready:
        response.status_code = status.HTTP_503_SERVICE_UNAVAILABLE

    details = provider_details
    if not internal_auth_ok:
        details = "AI_INTERNAL_TOKEN no configurado. " + details

    return ReadinessResponse(
        status="ready" if is_ready else "not_ready",
        provider=provider.name,
        provider_implemented=provider.implemented,
        internal_auth_configured=internal_auth_ok,
        details=details,
    )
