#!/bin/bash
set -e

# Default port to 10000 if PORT is not set by Render
PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned PORT
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Execute Apache in foreground
exec apache2-foreground
