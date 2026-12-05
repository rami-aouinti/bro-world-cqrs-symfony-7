FROM python:3.13-alpine
WORKDIR /app
COPY server.py test_contracts.py sandboxctl.py ./
RUN mkdir /data && chown 65534:65534 /data
USER 65534:65534
EXPOSE 8080
CMD ["python","-u","server.py"]
