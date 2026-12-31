# Konteks build = folder irr-project (lihat irr-backend/docker-compose.yml)
FROM node:22.23.4-alpine AS assets
WORKDIR /app
COPY irr-frontend/package*.json ./irr-frontend/
RUN cd irr-frontend && npm ci
COPY irr-frontend ./irr-frontend
# Tailwind memindai blade milik backend
COPY irr-backend/resources/views ./irr-backend/resources/views
RUN cd irr-frontend && npm run build

# Nginx menyajikan file statis, sisanya diteruskan ke backend
FROM nginx:1.27-alpine
COPY irr-frontend/nginx.conf /etc/nginx/conf.d/default.conf
COPY irr-backend/public/favicon.ico irr-backend/public/ibs-logo.png irr-backend/public/robots.txt /usr/share/nginx/html/
COPY --from=assets /app/irr-backend/public/build /usr/share/nginx/html/build
