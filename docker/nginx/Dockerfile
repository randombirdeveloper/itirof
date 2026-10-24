ARG NGINX_IMAGE_TAG=1.27.3-alpine3.20
FROM nginxinc/nginx-unprivileged:${NGINX_IMAGE_TAG}

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --chown=nginx:nginx public /var/www/html/public
COPY --chown=nginx:nginx assets/dist /var/www/html/public/assets/dist

USER nginx

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=3s --retries=5 CMD wget -qO- http://127.0.0.1:8080/nginx-health || exit 1
