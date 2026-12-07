FROM python:3.13-alpine
WORKDIR /app
COPY catalog.py server.py test_contracts.py sandboxctl.py ./
RUN mkdir /data && chown 65534:65534 /data
USER 65534:65534
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1
EXPOSE 8080
CMD ["python","server.py"]
