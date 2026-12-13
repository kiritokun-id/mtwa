FROM php:8.3-fpm-alpine
RUN docker-php-ext-install pdo_mysql
ENV TZ=Asia/Jakarta
RUN { echo 'date.timezone=Asia/Jakarta'; echo 'expose_php=Off'; echo 'upload_max_filesize=20M'; echo 'post_max_size=22M'; \
      echo 'session.cookie_httponly=1'; echo 'session.cookie_samesite=Lax'; echo 'session.use_strict_mode=1'; } > /usr/local/etc/php/conf.d/mtwa.ini \
 && printf '[global]\nerror_log=/var/log/php/fpm.log\n[www]\nclear_env=no\ncatch_workers_output=yes\naccess.log=/var/log/php/access.log\nphp_admin_value[error_log]=/var/log/php/php_error.log\nphp_admin_flag[log_errors]=on\n' > /usr/local/etc/php-fpm.d/zz-mtwa.conf
