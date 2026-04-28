$stdin = [Console]::In.ReadToEnd()
$result = $stdin | docker exec -i ai-readme-php-1 php /var/www/html/.clinerules/hooks/check_ai_readme.php 2>$null
if ($result) {
    Write-Output $result
}
