from typing import Literal

from pydantic import BaseModel, Field, field_validator


class ContextItem(BaseModel):
    """Fragmento de contexto autorizado explícitamente por phpBB (nunca datos sin ACL)."""

    source_type: Literal["forum_post", "wiki_article", "policy", "other"] = "forum_post"
    title: str = Field(default="", max_length=200)
    content: str = Field(..., min_length=1, max_length=4000)
    reference_url: str | None = Field(default=None, max_length=500)


class VerifiedSource(BaseModel):
    """Referencia verificada entregada por phpBB (nunca inventada por el proveedor)."""

    title: str
    reference_url: str | None = None
    source_type: str = "forum_post"


class ChatRequest(BaseModel):
    message: str = Field(..., min_length=1, max_length=4000)
    context: list[ContextItem] = Field(default_factory=list, max_length=10)
    locale: Literal["es", "en"] = "es"

    @field_validator("message")
    @classmethod
    def strip_message(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("El mensaje no puede estar vacío.")
        return cleaned


class ChatResponse(BaseModel):
    answer: str
    provider: str
    sources: list[VerifiedSource] = Field(default_factory=list)
    request_id: str
    auto_publish: bool = False


class ThreadMessage(BaseModel):
    """Mensaje individual de un hilo autorizado por phpBB (tratado como dato no confiable)."""

    author_role: Literal["student", "moderator", "admin", "guest"] = "student"
    content: str = Field(..., min_length=1, max_length=4000)


class SummarizeRequest(BaseModel):
    topic_title: str = Field(..., min_length=1, max_length=255)
    posts: list[ThreadMessage] = Field(..., min_length=1, max_length=50)
    locale: Literal["es", "en"] = "es"


class SummarizeResponse(BaseModel):
    summary: str
    key_points: list[str]
    provider: str
    request_id: str
    auto_publish: bool = False


class SuggestRequest(BaseModel):
    topic_title: str = Field(..., min_length=1, max_length=255)
    posts: list[ThreadMessage] = Field(..., min_length=1, max_length=30)
    user_goal: str = Field(default="", max_length=500)
    tone: Literal["academic", "helpful", "concise"] = "helpful"
    locale: Literal["es", "en"] = "es"


class SuggestResponse(BaseModel):
    draft: str
    disclaimer: str
    provider: str
    request_id: str
    auto_publish: bool = False


class HealthResponse(BaseModel):
    status: Literal["ok"]
    service: str
    app_name: str
    provider: str


class ReadinessResponse(BaseModel):
    status: Literal["ready", "not_ready"]
    provider: str
    provider_implemented: bool
    internal_auth_configured: bool
    details: str
