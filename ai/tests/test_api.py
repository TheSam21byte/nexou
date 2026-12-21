import asyncio

import pytest
from fastapi.testclient import TestClient

from app.api.dependencies import get_provider
from app.core.config import Settings, get_settings
from app.domain.schemas import ChatRequest, SuggestRequest, SummarizeRequest
from app.main import create_app


class FailingProvider:
    name = "failing"
    implemented = True

    def is_configured(self) -> tuple[bool, str]:
        return True, "ok"

    async def chat(self, payload: ChatRequest) -> str:
        raise RuntimeError("Fallo simulado del proveedor")

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        raise RuntimeError("Fallo simulado del proveedor")

    async def suggest(self, payload: SuggestRequest) -> str:
        raise RuntimeError("Fallo simulado del proveedor")


class SlowProvider:
    name = "slow"
    implemented = True

    def is_configured(self) -> tuple[bool, str]:
        return True, "ok"

    async def chat(self, payload: ChatRequest) -> str:
        await asyncio.sleep(0.5)
        return "nunca llega"

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        await asyncio.sleep(0.5)
        return "nunca llega", []

    async def suggest(self, payload: SuggestRequest) -> str:
        await asyncio.sleep(0.5)
        return "nunca llega"


def build_client(settings: Settings, provider_override=None) -> TestClient:
    app = create_app()
    app.dependency_overrides[get_settings] = lambda: settings
    if provider_override is not None:
        app.dependency_overrides[get_provider] = lambda: provider_override
    return TestClient(app)


@pytest.fixture
def default_settings() -> Settings:
    return Settings(
        APP_NAME="NexoU",
        AI_PROVIDER="mock",
        AI_INTERNAL_TOKEN="test-internal-token-1234567890",
        AI_REQUEST_TIMEOUT_SECONDS=5.0,
        AI_MAX_INPUT_CHARS=500,
    )


def test_health_and_readiness_ok(default_settings: Settings) -> None:
    client = build_client(default_settings)

    health_resp = client.get("/health")
    assert health_resp.status_code == 200
    assert health_resp.json()["status"] == "ok"
    assert health_resp.json()["provider"] == "mock"

    ready_resp = client.get("/health/ready")
    assert ready_resp.status_code == 200
    body = ready_resp.json()
    assert body["status"] == "ready"
    assert body["provider_implemented"] is True
    assert body["internal_auth_configured"] is True


def test_readiness_fails_when_token_missing() -> None:
    settings = Settings(AI_PROVIDER="mock", AI_INTERNAL_TOKEN="")
    client = build_client(settings)

    ready_resp = client.get("/health/ready")
    assert ready_resp.status_code == 503
    assert ready_resp.json()["status"] == "not_ready"
    assert ready_resp.json()["internal_auth_configured"] is False


def test_chat_valid_mock_response(default_settings: Settings) -> None:
    client = build_client(default_settings)
    resp = client.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": default_settings.ai_internal_token},
        json={
            "message": "¿Qué debo considerar al iniciar una tesis?",
            "context": [
                {
                    "source_type": "wiki_article",
                    "title": "Guía de tesis",
                    "content": "Define primero el problema y objetivos.",
                    "reference_url": "/wiki/guia-tesis",
                }
            ],
        },
    )
    assert resp.status_code == 200
    data = resp.json()
    assert data["provider"] == "mock"
    assert data["auto_publish"] is False
    assert data["request_id"]
    assert len(data["sources"]) == 1
    assert data["sources"][0]["reference_url"] == "/wiki/guia-tesis"


def test_summarize_valid_mock_response(default_settings: Settings) -> None:
    client = build_client(default_settings)
    resp = client.post(
        "/api/v1/summarize",
        headers={"X-Internal-Token": default_settings.ai_internal_token},
        json={
            "topic_title": "Becas de intercambio 2027",
            "posts": [
                {"author_role": "student", "content": "La convocatoria abre en marzo."},
                {"author_role": "moderator", "content": "Revisar requisitos de promedio."},
            ],
        },
    )
    assert resp.status_code == 200
    data = resp.json()
    assert data["provider"] == "mock"
    assert data["auto_publish"] is False
    assert len(data["key_points"]) >= 2


def test_suggest_valid_mock_response(default_settings: Settings) -> None:
    client = build_client(default_settings)
    resp = client.post(
        "/api/v1/suggest",
        headers={"X-Internal-Token": default_settings.ai_internal_token},
        json={
            "topic_title": "Recomendaciones para el primer ciclo",
            "posts": [{"author_role": "student", "content": "¿Cómo organizar el horario?"}],
            "user_goal": "Dar consejos prácticos de organización",
            "tone": "helpful",
        },
    )
    assert resp.status_code == 200
    data = resp.json()
    assert data["provider"] == "mock"
    assert data["auto_publish"] is False
    assert "No se publica automáticamente" in data["disclaimer"]


def test_invalid_input_returns_422(default_settings: Settings) -> None:
    client = build_client(default_settings)
    headers = {"X-Internal-Token": default_settings.ai_internal_token}

    empty_resp = client.post("/api/v1/chat", headers=headers, json={"message": "   "})
    assert empty_resp.status_code == 422

    oversized = client.post(
        "/api/v1/chat",
        headers=headers,
        json={"message": "a" * 600, "context": []},
    )
    assert oversized.status_code == 422
    assert oversized.json()["detail"]["code"] == "INPUT_TOO_LARGE"


def test_authentication_failures(default_settings: Settings) -> None:
    client = build_client(default_settings)

    no_header = client.post("/api/v1/chat", json={"message": "Hola", "context": []})
    assert no_header.status_code == 401

    wrong_header = client.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": "wrong-token"},
        json={"message": "Hola", "context": []},
    )
    assert wrong_header.status_code == 401

    unconfigured = build_client(Settings(AI_PROVIDER="mock", AI_INTERNAL_TOKEN=""))
    fail_closed = unconfigured.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": "anything"},
        json={"message": "Hola", "context": []},
    )
    assert fail_closed.status_code == 503
    assert fail_closed.json()["detail"]["code"] == "AUTH_NOT_CONFIGURED"


def test_provider_not_implemented_returns_501() -> None:
    settings = Settings(
        AI_PROVIDER="ollama",
        AI_INTERNAL_TOKEN="test-token-123",
    )
    client = build_client(settings)

    ready = client.get("/health/ready")
    assert ready.status_code == 503
    assert ready.json()["provider_implemented"] is False

    resp = client.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": "test-token-123"},
        json={"message": "Hola", "context": []},
    )
    assert resp.status_code == 501
    assert resp.json()["detail"]["code"] == "PROVIDER_NOT_IMPLEMENTED"


def test_gemini_without_api_key_returns_503() -> None:
    settings = Settings(
        AI_PROVIDER="gemini",
        AI_INTERNAL_TOKEN="test-token-123",
        GEMINI_API_KEY="",
    )
    client = build_client(settings)

    ready = client.get("/health/ready")
    assert ready.status_code == 503
    body = ready.json()
    assert body["provider"] == "gemini"
    assert body["provider_implemented"] is True
    assert body["status"] == "not_ready"

    resp = client.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": "test-token-123"},
        json={"message": "Hola", "context": []},
    )
    assert resp.status_code == 503
    assert resp.json()["detail"]["code"] == "PROVIDER_NOT_CONFIGURED"


def test_provider_error_returns_502(default_settings: Settings) -> None:
    client = build_client(default_settings, provider_override=FailingProvider())
    resp = client.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": default_settings.ai_internal_token},
        json={"message": "Hola", "context": []},
    )
    assert resp.status_code == 502
    assert resp.json()["detail"]["code"] == "PROVIDER_ERROR"


def test_provider_timeout_returns_504() -> None:
    settings = Settings(
        AI_PROVIDER="mock",
        AI_INTERNAL_TOKEN="test-token-123",
        AI_REQUEST_TIMEOUT_SECONDS=0.1,
    )
    client = build_client(settings, provider_override=SlowProvider())
    resp = client.post(
        "/api/v1/chat",
        headers={"X-Internal-Token": "test-token-123"},
        json={"message": "Hola", "context": []},
    )
    assert resp.status_code == 504
    assert resp.json()["detail"]["code"] == "PROVIDER_TIMEOUT"
