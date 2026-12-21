class AIServiceError(Exception):
    """Error base controlado del servicio de IA."""

    def __init__(self, code: str, message: str, status_code: int = 500) -> None:
        super().__init__(message)
        self.code = code
        self.message = message
        self.status_code = status_code


class InputLimitExceededError(AIServiceError):
    def __init__(self, max_chars: int) -> None:
        super().__init__(
            code="INPUT_TOO_LARGE",
            message=f"La entrada supera el límite permitido de {max_chars} caracteres.",
            status_code=422,
        )


class ProviderNotConfiguredError(AIServiceError):
    def __init__(self, provider_name: str, reason: str) -> None:
        super().__init__(
            code="PROVIDER_NOT_CONFIGURED",
            message=f"El proveedor '{provider_name}' no está configurado correctamente: {reason}",
            status_code=503,
        )


class ProviderNotImplementedError(AIServiceError):
    def __init__(self, provider_name: str) -> None:
        super().__init__(
            code="PROVIDER_NOT_IMPLEMENTED",
            message=(
                f"El proveedor '{provider_name}' está reservado para una fase posterior "
                "y no está implementado actualmente. Usa AI_PROVIDER=mock o AI_PROVIDER=gemini."
            ),
            status_code=501,
        )


class ProviderRateLimitError(AIServiceError):
    def __init__(
        self,
        message: str = (
            "El proveedor de IA alcanzó temporalmente su límite de consumo o cuota. "
            "Intenta nuevamente en unos minutos."
        ),
    ) -> None:
        super().__init__(
            code="PROVIDER_RATE_LIMIT",
            message=message,
            status_code=429,
        )


class ProviderExecutionError(AIServiceError):
    def __init__(self, message: str = "Error al ejecutar el proveedor de IA.") -> None:
        super().__init__(
            code="PROVIDER_ERROR",
            message=message,
            status_code=502,
        )


class ProviderTimeoutError(AIServiceError):
    def __init__(self, timeout_seconds: float) -> None:
        super().__init__(
            code="PROVIDER_TIMEOUT",
            message=f"El proveedor de IA excedió el tiempo límite de {timeout_seconds}s.",
            status_code=504,
        )
