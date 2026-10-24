set -eu

ROOT_DIR="$(CDPATH="" cd -- "$(dirname -- "$0")/../.." && pwd)"
OUT_ZIP="${1:-$ROOT_DIR/storage/cache/hosting-release.zip}"
STAGE_DIR="$(mktemp -d)"

cleanup() {
    rm -rf "$STAGE_DIR"
}
trap cleanup EXIT

mkdir -p "$(dirname -- "$OUT_ZIP")"

for item in app bin config database resources extensions themes public assets deploy composer.json composer.lock .env.example LICENSE; do
    if [ -e "$ROOT_DIR/$item" ]; then
        cp -R "$ROOT_DIR/$item" "$STAGE_DIR/$item"
    fi
done

rm -rf "$STAGE_DIR/public/assets/dist"
cp "$ROOT_DIR/deploy/hosting/htaccess.apache" "$STAGE_DIR/public/.htaccess"
cp "$ROOT_DIR/deploy/hosting/user.ini" "$STAGE_DIR/public/.user.ini"

mkdir -p "$STAGE_DIR/storage/cache" "$STAGE_DIR/storage/logs" "$STAGE_DIR/storage/uploads"
: > "$STAGE_DIR/storage/cache/.gitkeep"
: > "$STAGE_DIR/storage/logs/.gitkeep"
: > "$STAGE_DIR/storage/uploads/.gitkeep"

composer install --working-dir="$STAGE_DIR" --no-dev --optimize-autoloader --no-interaction --prefer-dist

APP_BASE_PATH="$STAGE_DIR" php "$STAGE_DIR/bin/console" assets:publish

rm -f "$OUT_ZIP"
php -r '
$stage = rtrim($argv[1], DIRECTORY_SEPARATOR);
$out = $argv[2];
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Failed to open zip archive\n");
    exit(1);
}
$prefixLen = strlen($stage) + 1;
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $item) {
    $path = $item->getPathname();
    $rel = str_replace(DIRECTORY_SEPARATOR, "/", substr($path, $prefixLen));
    if ($item->isDir()) {
        $zip->addEmptyDir($rel);
    } else {
        $zip->addFile($path, $rel);
    }
}
$zip->close();
' "$STAGE_DIR" "$OUT_ZIP"
