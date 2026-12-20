from fastapi import APIRouter, Depends

from app.api.dependencies import get_ai_service
from app.core.security import verify_internal_token
from app.domain.schemas import (
    ChatRequest,
    ChatResponse,
    SuggestRequest,
    SuggestResponse,
    SummarizeRequest,
    SummarizeResponse,
)
from app.services.ai_service import AIService

router = APIRouter(
    prefix="/api/v1",
    tags=["ai-v1"],
    dependencies=[Depends(verify_internal_token)],
)


@router.post("/chat", response_model=ChatResponse)
async def chat_endpoint(
    payload: ChatRequest,
    service: AIService = Depends(get_ai_service),
) -> ChatResponse:
    return await service.chat(payload)


@router.post("/summarize", response_model=SummarizeResponse)
async def summarize_endpoint(
    payload: SummarizeRequest,
    service: AIService = Depends(get_ai_service),
) -> SummarizeResponse:
    return await service.summarize(payload)


@router.post("/suggest", response_model=SuggestResponse)
async def suggest_endpoint(
    payload: SuggestRequest,
    service: AIService = Depends(get_ai_service),
) -> SuggestResponse:
    return await service.suggest(payload)
