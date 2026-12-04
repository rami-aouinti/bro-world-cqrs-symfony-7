FROM node:22-alpine AS build
WORKDIR /app
COPY package*.json ./
RUN if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; else npm install --no-audit --no-fund; fi
COPY . .
ARG APP
ARG VITE_KEYCLOAK_URL=http://localhost:8081
ENV VITE_KEYCLOAK_URL=$VITE_KEYCLOAK_URL
RUN npm run build -- --mode "$APP"
FROM nginx:alpine
ARG APP
COPY --from=build /app/dist/ /usr/share/nginx/html/
COPY nginx/ /tmp/config/
RUN cp "/tmp/config/$APP.conf" /etc/nginx/conf.d/default.conf && rm -rf /tmp/config
EXPOSE 8080
