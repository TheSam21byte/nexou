from app.domain.schemas import ChatRequest, SuggestRequest, SummarizeRequest


class MockAIProvider:
    """Proveedor determinista para desarrollo, pruebas y CI sin claves ni internet."""

    name = "mock"
    implemented = True

    def is_configured(self) -> tuple[bool, str]:
        return True, "Proveedor mock determinista activo (sin llamadas externas)."

    async def chat(self, payload: ChatRequest) -> str:
        ctx_note = (
            f" Se recibieron {len(payload.context)} fragmento(s) de contexto autorizado."
            if payload.context
            else ""
        )
        return (
            f"[mock] Respuesta orientativa sobre: '{payload.message[:120]}'.{ctx_note} "
            "Verifica siempre la información con fuentes académicas oficiales."
        )

    async def summarize(self, payload: SummarizeRequest) -> tuple[str, list[str]]:
        count = len(payload.posts)
        summary = (
            f"[mock] Resumen del hilo '{payload.topic_title}' basado en "
            f"{count} publicación(es) autorizada(s)."
        )
        key_points = [
            f"Tema principal: {payload.topic_title}",
            f"Total de aportes analizados: {count}",
            "Contenido tratado como datos no confiables; revisión humana requerida.",
        ]
        return summary, key_points

    async def suggest(self, payload: SuggestRequest) -> str:
        goal_part = f" Objetivo indicado: {payload.user_goal}." if payload.user_goal else ""
        return (
            f"[mock] Borrador sugerido (tono: {payload.tone}) para '{payload.topic_title}' "
            f"considerando {len(payload.posts)} publicación(es).{goal_part} "
            "Revisa y edita este borrador antes de publicarlo manualmente."
        )
