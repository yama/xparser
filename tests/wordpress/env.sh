# Usage: source env.sh <min|latest>
case "${1:-latest}" in
  min)    export WP_IMAGE=wordpress:6.5-php8.1-apache CLI_IMAGE=wordpress:cli-php8.1 WP_PORT=8065 XP_PROJECT=xparser-min ;;
  latest) export WP_IMAGE=wordpress:php8.4-apache     CLI_IMAGE=wordpress:cli-php8.4 WP_PORT=8084 XP_PROJECT=xparser-latest ;;
  *) echo "unknown env: $1" >&2; return 1 ;;
esac
export XP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
wpcli() { docker compose -f "$XP_DIR/compose.yml" -p "$XP_PROJECT" run --rm -T cli wp "$@" 2>&1 | { grep -v -E '^( Container| Network| Volume|time=)' || true; }; }
