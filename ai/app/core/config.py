from functools import lru_cache
from typing import Literal

from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    """Configuración tipada del servicio FastAPI."""

    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
    )

    app_name: str = Field(default="NexoU", alias="APP_NAME")
    ai_provider: Literal["mock", "gemini", "ollama"] = Field(
        default="mock", alias="AI_PROVIDER"
    )
    ai_internal_token: str = Field(default="", alias="AI_INTERNAL_TOKEN")
    ai_request_timeout_seconds: float = Field(
        default=15.0, ge=0.1, le=120.0, alias="AI_REQUEST_TIMEOUT_SECONDS"
    )
    ai_max_input_chars: int = Field(
        default=4000, ge=100, le=32000, alias="AI_MAX_INPUT_CHARS"
    )
    ai_log_level: str = Field(default="INFO", alias="AI_LOG_LEVEL")

    # Configuración opcional para fases posteriores (no requerida en Fase 0)
    gemini_api_key: str = Field(default="", alias="GEMINI_API_KEY")
    gemini_model: str = Field(default="gemini-3.5-flash-lite", alias="GEMINI_MODEL")
    ollama_base_url: str = Field(
        default="http://host.docker.internal:11434", alias="OLLAMA_BASE_URL"
    )
    ollama_model: str = Field(default="qwen3:1.7b", alias="OLLAMA_MODEL")


@lru_cache
def get_settings() -> Settings:
    return Settings()
