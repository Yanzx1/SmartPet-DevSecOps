FROM php:8.4-cli-bookworm@sha256:93a0fed307238c5645ccff9d4b87625bd5b96fdfa987e243dab531fd6140bac8
WORKDIR /app
COPY app/ ./app/
COPY seed/ ./seed/
USER 10001:10001
EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=3s CMD ["php", "-r", "exit(@file_get_contents('http://127.0.0.1:8000/health')===false?1:0);"]
CMD ["php", "-S", "0.0.0.0:8000", "-t", "/app/app", "/app/app/main.php"]
