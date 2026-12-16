# Stage 1: Build the Vue application
FROM node:22.24.0-alpine AS builder

WORKDIR /app

# Install dependencies first for better build caching
COPY package*.json ./
RUN npm ci

# Copy source files and build production assets
COPY . .

# Vite embeds this value into the frontend at build time
ARG VITE_API_BASE_URL=http://localhost:8000/api
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}

RUN npm run build


# Stage 2: Serve static files with non-root Nginx on Alpine
FROM nginx:1.30.9-alpine AS production

# Upgrade Alpine packages to patch OS-level CVEs (e.g. busybox)
RUN apk upgrade --no-cache

# Replace the default Nginx configuration (listens on unprivileged port 8080)
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Copy only the compiled frontend from the builder stage with nginx ownership
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html

# Grant nginx user write access to cache, logs, conf.d, and PID file
RUN chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d \
    && touch /var/run/nginx.pid \
    && chown nginx:nginx /var/run/nginx.pid

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
