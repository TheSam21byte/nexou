FROM python:3.12.10-slim-bookworm

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1

WORKDIR /app

# Crear usuario no-root dedicado
RUN groupadd --system --gid 10001 aiuser \
    && useradd --system --uid 10001 --gid aiuser --home /app --shell /usr/sbin/nologin aiuser

COPY requirements.txt /app/requirements.txt
RUN pip install --upgrade pip==25.0.1 \
    && pip install -r /app/requirements.txt

COPY app /app/app

RUN chown -R aiuser:aiuser /app

USER aiuser

EXPOSE 8000

HEALTHCHECK --interval=20s --timeout=5s --start-period=15s --retries=3 \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8000/health', timeout=3)"

CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
