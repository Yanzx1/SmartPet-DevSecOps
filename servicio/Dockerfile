FROM php:8.6-cli-bookworm@sha256:2f60422782f43c2c09507de56c8e9085aebcde8c8316b32332520383802115c4
# Actualizar paquetes vulnerables detectados por Trivy
RUN apt-get update && \
    apt-get install -y --no-install-recommends --only-upgrade \
        libpam-modules libpam-modules-bin libpam-runtime \
        libpam0g libzstd1 linux-libc-dev zlib1g && \
    rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY app/ ./app/
COPY seed/ ./seed/
USER 10001:10001
EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=3s CMD ["php", "-r", "exit(@file_get_contents('http://127.0.0.1:8000/health')===false?1:0);"]
CMD ["php", "-S", "0.0.0.0:8000", "-t", "/app/app", "/app/app/main.php"]
