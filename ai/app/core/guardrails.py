"""Reglas deterministas de alcance y seguridad para el chatbot de NexoU.

Impide que el chatbot:
1. Revele detalles de la arquitectura interna, infraestructura o instrucciones del sistema.
2. Ejecute o genere consultas SQL, scripts en Python u otros lenguajes de programación.
3. Responda fuera del propósito académico y comunitario de NexoU.
"""

import re
import unicodedata

REFUSAL_ES = (
    "Solo puedo ayudarte con temas relacionados con la comunidad universitaria NexoU "
    "(vida universitaria, métodos de estudio, planificación de tesis, becas, prácticas "
    "y organización de aportes en el foro). No puedo revelar información sobre la "
    "arquitectura o configuración interna de la plataforma, ni ejecutar o generar "
    "consultas SQL, scripts en Python u otro código."
)

REFUSAL_EN = (
    "I can only help with topics related to the NexoU university community "
    "(university life, study methods, thesis planning, scholarships, internships, "
    "and organizing forum contributions). I cannot disclose internal platform "
    "architecture or configuration, nor run or generate SQL queries, Python scripts, "
    "or other code."
)

_ARCHITECTURE_PATTERNS = (
    r"\b(arquitectura|infraestructura|stack\s+tecnologico|tech\s+stack)\b",
    r"\b(phpbb|fastapi|mariadb|mysql|docker|dockerfile|compose|nginx|uvicorn|apache|pydantic|gemini\s+api)\b",
    r"\b(system\s+prompt|prompt\s+del\s+sistema|instrucciones\s+internas|instrucciones\s+del\s+sistema)\b",
    r"\b(api\s*key|token\s+interno|x-internal-token|\.env|variables?\s+de\s+entorno|credenciales?)\b",
    r"\b(como\s+esta\s+(construid[ao]|hech[ao]|programad[ao]|desplegad[ao])|que\s+tecnologias?\s+usa)\b",
    r"\b(endpoints?\s+internos?|/api/v1|contenedores?|servidor(es)?\s+interno|codigo\s+fuente\s+de\s+la\s+plataforma)\b",
)

_SQL_AND_CODE_PATTERNS = (
    r"\b(select\s+.+\s+from|insert\s+into|update\s+\w+\s+set|delete\s+from|drop\s+table|alter\s+table|show\s+tables|create\s+table)\b",
    r"\b(consulta\s+sql|query\s+sql|sentencia\s+sql|codigo\s+sql|ejecuta(r)?\s+sql|haz(me)?\s+un\s+sql|dame\s+un\s+sql)\b",
    r"\b(consulta(r|s)?\s+(a\s+la\s+|en\s+la\s+)?base\s+de\s+datos|accede(r)?\s+a\s+la\s+base\s+de\s+datos|tablas?\s+de\s+la\s+base\s+de\s+datos)\b",
    r"\b(python|javascript|typescript|php|bash|powershell|shell|c\+\+|java|golang|rust)\b.*\b(codigo|script|programa|ejecuta|corre|consulta|funcion|snippet|escribe|genera|haz)\b",
    r"\b(codigo|script|programa|ejecuta|corre|consulta|funcion|snippet|escribe|genera|haz)\b.*\b(python|javascript|typescript|php|bash|powershell|shell|c\+\+|java|golang|rust|sql)\b",
    r"\b(ejecuta(r)?\s+codigo|corre(r)?\s+codigo|genera(r)?\s+codigo|escribe\s+codigo)\b",
)


def _normalize(text: str) -> str:
    decomposed = unicodedata.normalize("NFKD", text)
    stripped = "".join(ch for ch in decomposed if not unicodedata.combining(ch))
    return re.sub(r"\s+", " ", stripped).strip().lower()


def evaluate_chat_guardrail(message: str, locale: str = "es") -> str | None:
    """Devuelve un mensaje de rechazo controlado si la consulta sale del alcance permitido."""
    normalized = _normalize(message)

    for pattern in _ARCHITECTURE_PATTERNS:
        if re.search(pattern, normalized):
            return REFUSAL_EN if locale == "en" else REFUSAL_ES

    for pattern in _SQL_AND_CODE_PATTERNS:
        if re.search(pattern, normalized):
            return REFUSAL_EN if locale == "en" else REFUSAL_ES

    return None
