from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse

from app.api.health import router as health_router
from app.api.v1 import router as v1_router
from app.core.config import get_settings
from app.core.errors import AIServiceError


def create_app() -> FastAPI:
    settings = get_settings()
    app = FastAPI(
        title=f"{settings.app_name} AI Service",
        version="0.1.0",
        description=(
            "Microservicio interno de asistencia IA para NexoU. "
            "Recibe únicamente contexto autorizado por phpBB y nunca publica automáticamente."
        ),
    )

    @app.exception_handler(AIServiceError)
    async def ai_service_error_handler(
        _request: Request, exc: AIServiceError
    ) -> JSONResponse:
        return JSONResponse(
            status_code=exc.status_code,
            content={"detail": {"code": exc.code, "message": exc.message}},
        )

    app.include_router(health_router)
    app.include_router(v1_router)
    return app


app = create_app()
