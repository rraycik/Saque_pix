FROM hyperf/hyperf:8.1-alpine-v3.18-swoole

LABEL maintainer="SaquePix" version="1.0" license="MIT"

ARG timezone

ENV TIMEZONE=${timezone:-"America/Sao_Paulo"} \
    APP_ENV=dev \
    SCAN_CACHEABLE=false

WORKDIR /opt/www

EXPOSE 9501

CMD ["php", "bin/hyperf.php", "start"]
