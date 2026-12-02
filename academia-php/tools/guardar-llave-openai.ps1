# Guarda la llave de OpenAI en app/config.php del servidor de la academia.
# La llave se pide oculta, viaja por SSH y NO se escribe en ningún archivo local.
$sec = Read-Host "Pega la llave de OpenAI (no se mostrara en pantalla)" -AsSecureString
$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec)
$key = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)

if ($key -notmatch '^sk-[A-Za-z0-9_\-]{20,}$') {
    Write-Host "Eso no parece una llave de OpenAI (debe empezar por sk-). No se guardo nada." -ForegroundColor Red
    exit 1
}

$aqui = Split-Path -Parent $MyInvocation.MyCommand.Path
scp -q "$aqui\poner-llave.php" "lospaisas:domains/academialospaisas.com/app/_poner_llave.php"
if ($LASTEXITCODE -ne 0) { Write-Host "No pude conectar con el servidor." -ForegroundColor Red; exit 1 }

$key | ssh lospaisas "cd ~/domains/academialospaisas.com/app && php _poner_llave.php; r=`$?; rm -f _poner_llave.php; exit `$r"
if ($LASTEXITCODE -eq 0) { Write-Host "Listo: llave guardada." -ForegroundColor Green }
else { Write-Host "Algo fallo; el archivo de configuracion no se modifico." -ForegroundColor Red }
$key = $null
