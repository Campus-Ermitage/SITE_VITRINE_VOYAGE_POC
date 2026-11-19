@echo off
REM Purge des comptes supprimes depuis plus de 2 jours (a lancer par le Planificateur de taches)
REM IMPORTANT : remplace le chemin ci-dessous par celui de TON projet
cd /d C:\chemin\vers\ton\projet
php bin\console app:purger-comptes >> var\purge.log 2>&1
