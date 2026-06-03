$files = @(
  'C:\wamp\bin\apache\apache2.4.59\bin\php.ini',
  'C:\wamp\bin\php\php8.3.6\php.ini',
  'C:\Users\user\Downloads\php-8.4.4-nts-Win32-vs17-x64\php.ini'
)
$caf = 'C:\wamp\bin\php\php8.3.6\extras\ssl\cacert.pem'
foreach ($t in $files) {
  if (Test-Path $t) {
    Copy-Item $t ($t + '.bak') -Force
    $c = Get-Content $t -Raw
    if ($c -notmatch 'curl.cainfo') {
      Add-Content -Path $t -Value "`r`n; Added cacert by script"
      Add-Content -Path $t -Value ("curl.cainfo = '" + $caf + "'")
      Add-Content -Path $t -Value ("openssl.cafile = '" + $caf + "'")
      Write-Output ("Appended lines to: " + $t)
    } else {
      # Replace existing lines
      $new = (Get-Content $t) -replace '(?m)^[\s;]*curl.cainfo\s*=.*', "curl.cainfo = '$caf'"
      $new = $new -replace '(?m)^[\s;]*openssl.cafile\s*=.*', "openssl.cafile = '$caf'"
      Set-Content -Path $t -Value $new
      Write-Output ("Replaced lines in: " + $t)
    }
  } else {
    Write-Output ("Not found: " + $t)
  }
}
Write-Output 'Done'
