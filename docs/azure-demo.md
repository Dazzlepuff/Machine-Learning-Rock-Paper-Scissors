# Azure classroom demo

The app runs on one Azure App Service instance, with
Azure Database for MySQL Flexible Server. Everyone can open the same HTTPS URL
on their own phone and choose Guest Login or register their own account.
Each browser has its own session and Markov model. Learning still clears on
Reset or reload; accounts and rounds are stored in MySQL.

The steps below use the Azure portal for resources and settings, PowerShell for
the ZIP upload, and the app's SSH terminal for importing the empty schema.
No Docker, build process, additional application server, or QR library is needed.
These steps create paid resources: review the price shown in your subscription
before creating them. Keep all demo resources in one resource group for cleanup.

## 1. Create a resource group

1. Sign in to <https://portal.azure.com> with your class/student subscription.
2. Search for **Resource groups**, select **Create**.
3. Select your subscription. Name the group `rg-rps-demo`.
4. Choose a nearby region offered by your subscription, such as Central US.
5. Select **Review + create**, then **Create**.

Use this same subscription, resource group, and region for both resources below.
If your student subscription reports a region/quota restriction, choose an
allowed region before creating either resource.

## 2. Create the PHP web app

1. Search for **App Services**, select **Create > Web App**.
2. Select `rg-rps-demo`.
3. The Team 2 web app is named `se480-rps-team2`. Use a different globally
   unique name only if creating a separate deployment.
4. Set **Publish** to **Code**, **Operating System** to **Linux**, and runtime
   to **PHP 8.4** if offered; **PHP 8.3** also supports this code.
5. Create an App Service plan in the same region. Choose **Basic B1**, with
   one instance, for the class demo. Review the displayed price.
6. Leave continuous deployment off for now. We will upload a ZIP directly.
   Do not add a database through the web app creation wizard; create it below.
7. Select **Review + create**, then **Create**.
8. Open the new App Service. Under **Configuration > General settings**
   (or the equivalent settings page in your portal), enable **HTTPS Only**
   and **Always On**. Keep the minimum inbound TLS version at 1.2 or newer.
9. Leave **Authentication** disabled so classmates can access the login menu
   without a Microsoft account. The app has its own optional account login.
10. From **Overview**, copy the actual **Default domain**. Azure may include a
    generated suffix/region in it; use the displayed value rather than guessing
    the URL from the app name.

## 3. Create MySQL Flexible Server

1. Search for **Azure Database for MySQL flexible servers**, select **Create**.
2. Select `rg-rps-demo` and the same region as the web app.
3. The Team 2 MySQL server is named `se-rps-db-team2`. Use a different unique
   name only if creating a separate deployment.
4. Select a supported MySQL 8.x version, preferably **8.4** when offered.
5. Select the development workload and the smallest available **Burstable**
   compute size suitable for your subscription (B1ms when offered). Use the
   minimum storage offered, and leave high availability disabled for this demo.
6. Choose **MySQL authentication**. Set an administrator name and generate a
   strong password. Save the exact username and password in your password manager;
   do not put it in source code or the deployment ZIP.
7. Under **Networking**, choose **Public access (allowed IP addresses)**.
   Enable **Allow public access to this resource through the internet using a
   public IP address** so the app can connect through the firewall rules below.
   Do not allow the entire internet. We will add only the web app's outbound IPs.
8. Keep encrypted connections/TLS enabled. Keep `lower_case_table_names` at
   its default of `1`, matching the project's existing table names.
9. Review the price and select **Create**.
10. Open the server, go to **Databases**, and add `rock_paper_scissors`.
    If the portal asks, select character set `utf8mb4` and collation
    `utf8mb4_general_ci`.
11. Copy its **Server name/FQDN**. For Team 2 this is
    `se-rps-db-team2.mysql.database.azure.com`.

For this short-lived demo the initial import uses the administrator account.
Step 7 creates a database-scoped application user, so the running app will not
keep using the administrator credentials.

## 4. Allow the web app to connect to MySQL

1. Open the App Service's **Networking** page and find **Outbound addresses**.
2. Copy all outbound addresses. If the portal does not show them, open
   **Overview > JSON View** and find `outboundIpAddresses` and
   `possibleOutboundIpAddresses`. Use outbound addresses for these rules.
3. Open MySQL **Networking > Firewall rules**.
4. Add a rule for each distinct IP address. Give each rule a name such as
   `webapp-01` and use that IP for both the start and end address. Save.

Classmates need access only to the HTTPS website, so do not add their IPs to
the database firewall. SSH import runs from the web app too, so you do not need
to add your laptop IP. Recheck these rules if you later change the hosting plan
or move the web app, because its outbound addresses can change.

## 5. Configure environment settings and startup

In App Service, open **Settings > Environment variables > App settings**.
Add the following values, then **Apply**:

| Name | Value |
| --- | --- |
| `DB_HOST` | `se-rps-db-team2.mysql.database.azure.com` |
| `DB_DATABASE` | `rock_paper_scissors` |
| `DB_USERNAME` | The administrator login shown on the MySQL server Overview, matching its case exactly |
| `DB_PASSWORD` | The MySQL administrator password, initially |
| `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |
| `RPS_PASSWORD_KEY` | A new random value generated below; save it and keep it stable |
| `SCM_DO_BUILD_DURING_DEPLOYMENT` | `false` |

Generate `RPS_PASSWORD_KEY` in local PowerShell and paste the result into its
Azure setting:

```powershell
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

The key preserves the current encryption-based login mechanism. Changing it
after accounts exist prevents those accounts from logging in. Use disposable
demo passwords; this branch deliberately retains the existing password format.

In **Configuration > General settings > Startup Command** (sometimes under
**Stack settings**), enter this as one line and save:

```sh
cp /home/site/wwwroot/deploy/nginx.conf /etc/nginx/sites-available/default && nginx -t && service nginx reload
```

This configures `/public` as the web root, makes `/` open the login menu, and
blocks dotfiles. The startup command reapplies the configuration after restarts.
The website may show an error until the ZIP in the next step is uploaded.

## 6. Upload the code from this branch

On your Windows computer, install Azure CLI once if needed:

```powershell
winget install --exact --id Microsoft.AzureCLI
```

Fully restart your terminal application after installation. Open PowerShell
in the repository root. Select the subscription ID shown on the web app's
Overview page, then deploy:

```powershell
az login
az account list --output table
$subscriptionId = Read-Host 'Subscription ID from the web app Overview page'
az account set --subscription $subscriptionId

$resourceGroup = 'rg-rps-demo'
$webApp = 'se480-rps-team2'
$packagePath = Join-Path $PWD 'rps-demo.zip'

Add-Type -AssemblyName System.IO.Compression,System.IO.Compression.FileSystem
$projectRoot = (Get-Location).Path
$packageFiles = @(Get-ChildItem -LiteralPath public,config,deploy -File -Recurse -Force)
$packageFiles += Get-Item -LiteralPath database/schema.sql
$zipStream = [IO.File]::Open($packagePath, [IO.FileMode]::Create)
$zip = [IO.Compression.ZipArchive]::new($zipStream, [IO.Compression.ZipArchiveMode]::Create)
try {
    foreach ($file in $packageFiles) {
        $entryName = $file.FullName.Substring($projectRoot.Length + 1).Replace('\', '/')
        [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $file.FullName, $entryName) | Out-Null
    }
} finally {
    $zip.Dispose()
}
az webapp deploy --resource-group $resourceGroup --name $webApp --src-path $packagePath --type zip
```

If `az login` cannot open a browser, use `az login --use-device-code`.
This ZIP command includes `.user.ini` and uses Linux-compatible entry names,
including on Windows PowerShell 5.1. Do not ZIP the containing project folder; `public/`,
`config/`, `deploy/`, and `database/schema.sql` must be at the ZIP's top level.
The ZIP contains the application, deployment configuration, and database schema.
Azure credentials stay in app settings. There are no build dependencies to
install on Azure.

## 7. Import the fresh schema and create the app user

Open App Service **Development Tools > SSH > Go**. Wait for its Bash terminal.
Do not run these commands in local PowerShell.

Run the following in the SSH terminal. It uses the app settings for the
initial administrator connection, and prompts for a new password for `rps_app`.
The password is not shown while you type or included in command history.
Run this first command on its own, type the password, and press Enter:

```sh
read -r -s -p 'New rps_app password (save it): ' RPS_APP_PASSWORD
```

Then paste this block:

```sh
echo
export RPS_APP_PASSWORD
php <<'PHP'
<?php
require '/home/site/wwwroot/config/database.php';
$conn = db_connect();
$conn->multi_query(file_get_contents('/home/site/wwwroot/database/schema.sql'));
do {
    if ($result = $conn->store_result()) { $result->free(); }
    if (!$conn->more_results()) { break; }
    $conn->next_result();
} while (true);
$password = getenv('RPS_APP_PASSWORD');
if (!$password) { throw new RuntimeException('An application password is required.'); }
$quotedPassword = "'" . $conn->real_escape_string($password) . "'";
$conn->query("CREATE USER IF NOT EXISTS 'rps_app'@'%' IDENTIFIED BY $quotedPassword");
$conn->query("GRANT SELECT, INSERT, UPDATE, DELETE ON rock_paper_scissors.* TO 'rps_app'@'%'");
$tls = $conn->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch_row();
if (empty($tls[1])) { throw new RuntimeException('Database TLS is not active.'); }
echo "Schema ready; application user created; TLS cipher: {$tls[1]}\n";
PHP
unset RPS_APP_PASSWORD
```

Expect `Schema ready; application user created; TLS cipher: ...`. If it fails,
check the error before proceeding. `CREATE USER IF NOT EXISTS` does not change
the password of an existing `rps_app` user, so if rerunning use its original
password rather than inventing another one.

Now return to App Service **Environment variables** and change:

| Name | New value |
| --- | --- |
| `DB_USERNAME` | `rps_app` |
| `DB_PASSWORD` | The new `rps_app` password you just saved |

Apply the settings and restart the App Service. The database administrator
password should no longer be in the app settings. Keep it in your password manager.

## 8. Verify the live website

1. Open the exact HTTPS **Default domain** copied from App Service Overview.
   It should redirect to `/user_login_menu.php`.
2. Use **Guest Login**, play several rounds, then Reset.
3. In an incognito/private window, register a new disposable account, log in,
   play rounds, and log out. Log in again to verify the stored scores load.
4. Open the site on a phone using mobile data to verify it is publicly reachable.
5. Check that `/config/db_login.php`, `/database/schema.sql`, and
   `/.user.ini` are blocked or return 404. They must never download as files.
6. Open the browser Network panel after login and confirm the session cookie
   has `Secure`, `HttpOnly`, and `SameSite=Lax`.

If a database request returns 503, check the DB hostname, app user/password,
`DB_SSL_CA`, and database firewall rules. If login returns 500, confirm the two
tables were created in the correct database. Check App Service **Log stream**
for startup errors; PHP errors are logged at `/home/LogFiles/php-errors.log`,
which you can inspect from SSH with `tail -n 50 /home/LogFiles/php-errors.log`.
If the root shows the Azure welcome page or 403, check the Startup Command,
ZIP layout, and `/home/site/wwwroot/deploy/nginx.conf`.

## 9. Share a QR code in class

Once the phone test passes, create a QR code for the exact HTTPS website URL.
Chrome's **Cast, save, and share > Create QR code** can download one to put on
your slides. Scan the final slide's QR code with another phone before class.
Use the root URL so people land on the login menu; they can choose Guest Login
to play immediately without registering. No Azure account is needed to play.

Keep one web app instance for this demo, with Always On enabled. Warm it up
before presenting. Everyone gets their own browser session; scores and round
history are per account for signed-in players. The model still learns locally
in each open page, rather than sharing learning across the class.

## 10. After class

If you no longer need the demo, delete **only `rg-rps-demo`**, after confirming
it contains only these demo resources. Deleting the group removes the web app,
hosting plan, database server, and its data. Stopping the web app alone does
not stop charges for its hosting plan or the database.

## Official references

- [PHP configuration, Nginx, and .user.ini](https://learn.microsoft.com/en-us/azure/app-service/configure-language-php)
- [PHP with MySQL on App Service](https://learn.microsoft.com/en-us/azure/app-service/tutorial-php-mysql-app)
- [ZIP deployment](https://learn.microsoft.com/en-us/azure/app-service/deploy-zip)
- [MySQL TLS connections](https://learn.microsoft.com/en-us/azure/mysql/flexible-server/security-tls-how-to-connect)
- [MySQL firewall rules](https://learn.microsoft.com/en-us/azure/mysql/flexible-server/security-how-to-manage-firewall-portal)
- [Chrome QR code sharing](https://support.google.com/chrome/answer/10051760)
