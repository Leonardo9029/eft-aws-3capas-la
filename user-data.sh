#!/bin/bash
dnf update -y
dnf install -y httpd php php-mysqli

cat << 'EOF' > /etc/httpd/conf.d/app_env.conf
SetEnv DB_HOST "ENDPOINT_RDS_AQUI"
SetEnv DB_USER "vegeta"
SetEnv DB_PASS "CLAVE_RDS_AQUI"
SetEnv DB_NAME "techstore_la"
SetEnv S3_IMG "URL_OBJETO_S3_AQUI"
EOF

curl -s https://raw.githubusercontent.com/TU_USUARIO_GITHUB/eft-aws-3capas-la/main/index.php -o /var/www/html/index.php

systemctl enable --now httpd