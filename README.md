# Klinika – menaxhimi i termineve dhe faturimit

Projekt për lëndën **Dizajni i Sistemit të Softuerit** (UBT, 2026).

Aplikacion ueb për recepsionin e një klinike private. Recepsionisti cakton termine te mjekët, sistemi e ndalon mbivendosjen e tyre, e krijon faturën vetë kur termini kryhet dhe e ndjek pagesën e saj.

## Tabela e përgjegjësive

| Anëtari | Moduli | Paketat | Klasat |
|---|---|---|---|
| Sharr Hadri | Terminet | `src/presentation/terminet`, `src/business/terminet`, `src/data/terminet` | `FaqjaTermineve`, `SherbimiTermineve`, `Termin`, `StatusTermini`, `DetajeTermini`, `Mjek`, `Specializim`, `OrarPune`, `Ore`, `VezhguesTermini`, `DepoTermineve`, `DepoMjekeve` |
| Jasin Krasniqi | Faturimi | `src/presentation/faturimi`, `src/business/faturimi`, `src/data/faturimi` | `FaqjaFaturave`, `SherbimiFaturimit`, `Fature`, `ZeFature`, `Pagese`, `StatusFature`, `Sherbim`, `StrategjiCmimi`, `CmimiStandard`, `CmimiMeSigurim`, `CmimiMeZbritje`, `FabrikaStrategjive`, `DepoFaturave`, `DepoSherbimeve` |
| I gjithë grupi | Puna e përbashkët | `src/*/perbashket`, `src/Aplikacioni.php`, `public/`, `database/`, `docs/` | Modeli konceptual, skeleti i shtresave, autentifikimi, pacientët, konfigurimi |

## Dokumentet

| Dokumenti | Fajlli |
|---|---|
| Modeli konceptual | [docs/01-modeli-konceptual.md](docs/01-modeli-konceptual.md) |
| Dokumenti i arkitekturës (SAD) | [docs/02-sad.md](docs/02-sad.md) |
| Dokumenti i dizajnit të detajuar (DDD) | [docs/03-ddd.md](docs/03-ddd.md) |

## Arkitektura

Stili **shtresor** me tri shtresa. Çdo shtresë thërret vetëm shtresën poshtë saj.

```
src/
  presentation/   perbashket/   terminet/   faturimi/     faqet dhe format
  business/       perbashket/   terminet/   faturimi/     rregullat e klinikës
  data/           perbashket/   terminet/   faturimi/     qasja në MySQL
```

Çdo modul kalon nëpër të tria shtresat. Modulet lidhen vetëm në shtresën e biznesit: Faturimi i përdor shërbimet `merrTermin` dhe `regjistroVezhgues` të Termineve.

Modelet e projektimit:

| Modeli | Klasat |
|---|---|
| Observer | `SherbimiTermineve` (subjekti), `VezhguesTermini`, `SherbimiFaturimit` (vëzhguesi) |
| Strategy | `StrategjiCmimi`, `CmimiStandard`, `CmimiMeSigurim`, `CmimiMeZbritje` |
| Factory | `FabrikaStrategjive` |
| Singleton | `LidhjaDb` |

## Instalimi

Kërkesat: PHP 8.1 ose më i ri me shtesën `pdo_mysql`, dhe MySQL 8.

1. Krijo bazën dhe të dhënat fillestare:

   ```
   mysql -u root -p < database/schema.sql
   mysql -u root -p --default-character-set=utf8mb4 < database/seed.sql
   ```

2. Kopjo `config/config.example.php` si `config/config.php` dhe vendos përdoruesin dhe fjalëkalimin e MySQL-it tënd.

3. Nise serverin:

   ```
   php -S localhost:8000 -t public
   ```

4. Hape `http://localhost:8000` dhe kyçu me:

   | Përdoruesi | Fjalëkalimi |
   |---|---|
   | `recepsioni` | `klinika123` |

## Testet

Testet e rregullave të biznesit nuk kërkojnë bazë të dhënash:

```
php tests/testo.php
```

## Si përdoret

1. Te **Terminet** zgjidh datën dhe mjekun. Shfaqen oraret e lira. Mjekët punojnë nga e hëna deri të premten.
2. Cakto terminin, pastaj konfirmoje.
3. Kur shtyp **U krye**, fatura krijohet vetë me shërbimin bazë të specializimit.
4. Te **Faturat** shto shërbime të tjera, ndrysho llojin e çmimit dhe regjistro pagesat.
