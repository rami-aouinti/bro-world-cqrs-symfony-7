FROM php:8.4-cli-alpine
WORKDIR /app
COPY public/ public/
COPY src/ src/
COPY config/ config/
EXPOSE 8080
USER 82
CMD ["php","-S","0.0.0.0:8080","public/index.php"]
