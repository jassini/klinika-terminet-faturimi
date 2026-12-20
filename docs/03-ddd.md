# Dokumenti i dizajnit të detajuar (DDD)

**Projekti:** Sistemi për menaxhimin e termineve dhe faturimit në klinikë private
**Lënda:** Dizajni i Sistemit të Softuerit, UBT, 2026

Ky dokument e vazhdon SAD-in (`02-sad.md`). SAD-i i përshkruan modulet nga jashtë. Këtu përshkruhen klasat brenda çdo moduli, paketat dhe operacionet, aq sa mjafton për ta shkruar kodin.

Teknologjia: PHP 8 pa framework, MySQL 8, PDO. Hapësira e emrave fillon me `Klinika` dhe e ndjek strukturën e dosjeve: klasa `Klinika\Business\Terminet\Termin` është në `src/business/terminet/Termin.php`.

## 1. Niveli i mesëm

### 1.1 Moduli Terminet

#### Diagrami i klasave

```mermaid
classDiagram
    direction TB

    class FaqjaTermineve {
        +trajto() void
    }
    class SherbimiTermineve {
        -vezhguesit VezhguesTermini[]
        -kohezgjatjaStandarde int
        +regjistroVezhgues(vezhguesi) void
        +listoMjeket() Mjek[]
        +gjejOraretELira(mjekId, data) string[]
        +caktoTermin(pacientId, mjekId, data, ora, arsyeja) Termin
        +konfirmoTermin(terminId) Termin
        +shtyjTermin(terminId, data, ora) Termin
        +anuloTermin(terminId) Termin
        +shenoSiTeKryer(terminId) Termin
        +shenoSiTeMunguar(terminId) Termin
        +merrTermin(terminId) DetajeTermini
        +listoPerDaten(data, mjekId) DetajeTermini[]
    }
    class VezhguesTermini {
        <<interface>>
        +terminiNdryshoi(termini, statusiIRi) void
    }
    class Termin {
        -id int
        -pacientId int
        -mjekId int
        -data string
        -oraFillimit string
        -kohezgjatja int
        -arsyeja string
        -statusi StatusTermini
        +iRi(...)$ Termin
        +konfirmo() void
        +shtyj(data, ora) void
        +anulo() void
        +kryej() void
        +mungo(tani) void
        +mbivendosetMe(ora, kohezgjatja) bool
        +oraMbarimit() string
    }
    class StatusTermini {
        <<enumeration>>
        I_CAKTUAR
        I_KONFIRMUAR
        I_KRYER
        I_ANULUAR
        I_MUNGUAR
        +eshteAktiv() bool
    }
    class DetajeTermini {
        +termini Termin
        +pacienti Pacient
        +mjeku Mjek
    }
    class Person {
        <<abstract>>
        +emriIPlote() string
    }
    class Pacient
    class Mjek {
        +numriLicences string
        +dataPunesimit string
    }
    class Specializim {
        +emri string
        +pershkrimi string
    }
    class OrarPune {
        +dita int
        +oraFillimit string
        +oraMbarimit string
        +perfshin(ora, kohezgjatja) bool
        +oretEFillimit(kohezgjatja) string[]
    }
    class DepoTermineve {
        +gjejSipasId(id) array
        +gjejTePloteSipasId(id) array
        +tePlotePerDaten(data, mjekId) array
        +perMjekunDheDaten(mjekId, data, statuset) array
        +shto(rreshti) int
        +perditeso(rreshti) void
    }
    class DepoMjekeve {
        +teGjithe() array
        +gjejSipasId(id) array
        +orariPerDiten(mjekId, dita) array
        +blloko(mjekId) void
    }

    FaqjaTermineve --> SherbimiTermineve
    SherbimiTermineve o-- VezhguesTermini : njofton
    SherbimiTermineve ..> Termin : krijon dhe ndryshon
    SherbimiTermineve ..> OrarPune
    SherbimiTermineve --> DepoTermineve
    SherbimiTermineve --> DepoMjekeve
    Termin --> StatusTermini
    DetajeTermini --> Termin
    DetajeTermini --> Pacient
    DetajeTermini --> Mjek
    Person <|-- Pacient
    Person <|-- Mjek
    Mjek --> Specializim
```

`FaqjaTermineve` është në shtresën e prezantimit, `DepoTermineve` dhe `DepoMjekeve` në shtresën e të dhënave. Klasat e tjera janë në shtresën e biznesit. `Person` dhe `Pacient` vijnë nga pjesa e përbashkët.

#### DeSCRIPTR

**De – Dekompozimi**

| Klasa | Shtresa | Roli |
|---|---|---|
| `FaqjaTermineve` | prezantimi | E shfaq orarin ditor dhe format. I përcjell veprimet te `SherbimiTermineve`. |
| `SherbimiTermineve` | biznesi | Ndërfaqja e modulit. I bashkërendon klasat e tjera dhe i njofton vëzhguesit. |
| `Termin` | biznesi | E mban gjendjen e një termini dhe i zbaton kalimet e lejuara. |
| `StatusTermini` | biznesi | Numërimi i statuseve. |
| `OrarPune` | biznesi | Një interval pune. E di cilat orë bien brenda tij. |
| `Mjek`, `Specializim` | biznesi | Të dhënat e mjekut. |
| `DetajeTermini` | biznesi | Termini bashkë me pacientin dhe mjekun, për shfaqje dhe për modulet e tjera. |
| `VezhguesTermini` | biznesi | Ndërfaqja që e zbatojnë dëgjuesit e ndryshimeve. |
| `Ore` | biznesi | Ndihmës për kthimin e orëve "HH:MM" në minuta. |
| `DepoTermineve`, `DepoMjekeve` | të dhënat | Leximi dhe ruajtja në MySQL. |

**S – Gjendjet.** Gjendjen e mban vetëm `Termin`, në atributin `statusi`. `SherbimiTermineve` mban listën e vëzhguesve, që mbushet një herë në nisje. Klasat e tjera nuk kanë gjendje që ndryshon.

**C – Bashkëpunimet.** `FaqjaTermineve` e thërret `SherbimiTermineve`. Shërbimi e hap transaksionin, e bllokon mjekun përmes `DepoMjekeve`, e ngarkon `Termin` nga rreshti i `DepoTermineve`, e thërret metodën e kalimit te `Termin`, e ruan rreshtin e ri dhe, pasi mbyllet transaksioni, e thërret `terminiNdryshoi` te çdo vëzhgues.

**R – Përgjegjësitë.** `Termin` përgjigjet për rregullin "cili kalim lejohet". `SherbimiTermineve` përgjigjet për rregullat që kërkojnë të dhëna të tjera: orari i punës, mbivendosja, ekzistenca e pacientit dhe e mjekut. Depot përgjigjen vetëm për SQL.

**I – Ndërfaqja.** Ndërfaqja e modulit janë metodat publike të `SherbimiTermineve`, që përfshijnë shërbimet e SAD-it (seksioni 4.1). Specifikimet janë në seksionin 2.2 të këtij dokumenti.

**P – Vetitë.** Caktimi, shtyrja dhe ndryshimi i statusit bëhen në transaksion me bllokim të rreshtit të mjekut. Për një mjek dhe një datë lexohen vetëm terminet aktive, me indeksin `(mjek_id, data)`, që kërkimi i orareve të lira të mbetet i shpejtë.

**T – Kalimet.** Si në diagramin e gjendjeve të SAD-it (4.1). Çdo kalim është një metodë e `Termin`: `konfirmo`, `shtyj`, `anulo`, `kryej`, `mungo`. Metoda hedh `GabimBiznesi` nëse statusi i tanishëm nuk e lejon kalimin.

**R – Marrëdhëniet.** Moduli përdor `SherbimiPacienteve`, `Pacient`, `Person` dhe `GabimBiznesi` nga `business/perbashket`, dhe `Depo` nga `data/perbashket`. Nuk përdor asnjë klasë të modulit Faturimi.

### 1.2 Moduli Faturimi

#### Diagrami i klasave

```mermaid
classDiagram
    direction TB

    class FaqjaFaturave {
        +trajto() void
    }
    class VezhguesTermini {
        <<interface>>
        +terminiNdryshoi(termini, statusiIRi) void
    }
    class SherbimiTermineve {
        +merrTermin(terminId) DetajeTermini
        +regjistroVezhgues(vezhguesi) void
    }
    class SherbimiFaturimit {
        +terminiNdryshoi(termini, statusiIRi) void
        +krijoFaturePerTermin(terminId) Fature
        +shtoZe(faturaId, sherbimId, sasia) Fature
        +hiqZe(faturaId, zeId) Fature
        +ndryshoLlojinECmimit(faturaId, lloji) Fature
        +regjistroPagese(faturaId, shuma, menyra) Fature
        +anuloFature(faturaId) float
        +merrFaturen(faturaId) Fature
        +borxhiIPacientit(pacientId) float
        +listoFaturat() Fature[]
        +listoSherbimet() Sherbim[]
    }
    class Fature {
        -id int
        -numri string
        -terminId int
        -pacientId int
        -dataLeshimit string
        -llojiCmimit string
        -statusi StatusFature
        +eRe(...)$ Fature
        +shtoZe(sherbimi, sasia, strategjia) void
        +hiqZe(zeId) void
        +ndryshoLlojinECmimit(strategjia) void
        +regjistroPagese(shuma, menyra, data) void
        +anulo() float
        +totali() float
        +ePaguara() float
        +mbetja() float
    }
    class ZeFature {
        +sherbimId int
        +emriSherbimit string
        +sasia int
        +cmimiNjesi float
        -zbritja float
        +zbatoStrategjine(strategjia) void
        +nentotali() float
    }
    class Pagese {
        +data string
        +shuma float
        +menyra string
    }
    class StatusFature {
        <<enumeration>>
        E_HAPUR
        PJESERISHT_E_PAGUAR
        E_PAGUAR
        E_ANULUAR
    }
    class Sherbim {
        +emri string
        +cmimiBaze float
        +kohezgjatja int
        +eshteBaze bool
    }
    class StrategjiCmimi {
        <<interface>>
        +kodi() string
        +emri() string
        +zbritja(cmimiNjesi, sasia) float
    }
    class CmimiStandard
    class CmimiMeSigurim
    class CmimiMeZbritje
    class FabrikaStrategjive {
        +krijo(kodi)$ StrategjiCmimi
        +teGjitha()$ StrategjiCmimi[]
    }
    class DepoFaturave {
        +gjejSipasId(id) array
        +teGjitha() array
        +perPacientin(pacientId, statuset) array
        +ekzistonPerTerminin(terminId) bool
        +numriRendorIRadhes(viti) int
        +blloko(id) void
        +ruaj(fatura, zerat, pagesat) int
    }
    class DepoSherbimeve {
        +teGjitha() array
        +gjejSipasId(id) array
        +bazePerSpecializimin(specializimId) array
    }

    FaqjaFaturave --> SherbimiFaturimit
    VezhguesTermini <|.. SherbimiFaturimit
    SherbimiFaturimit --> SherbimiTermineve : merrTermin
    SherbimiFaturimit ..> Fature : krijon dhe ndryshon
    SherbimiFaturimit ..> FabrikaStrategjive
    SherbimiFaturimit --> DepoFaturave
    SherbimiFaturimit --> DepoSherbimeve
    Fature "1" o-- "1..*" ZeFature
    Fature "1" --> "0..*" Pagese
    Fature --> StatusFature
    Fature ..> StrategjiCmimi
    Fature ..> Sherbim
    ZeFature ..> StrategjiCmimi
    FabrikaStrategjive ..> StrategjiCmimi : krijon
    StrategjiCmimi <|.. CmimiStandard
    StrategjiCmimi <|.. CmimiMeSigurim
    StrategjiCmimi <|.. CmimiMeZbritje
```

`FaqjaFaturave` është në shtresën e prezantimit, `DepoFaturave` dhe `DepoSherbimeve` në shtresën e të dhënave. `VezhguesTermini` dhe `SherbimiTermineve` i takojnë modulit Terminet dhe janë vizatuar vetëm për ta treguar lidhjen.

#### DeSCRIPTR

**De – Dekompozimi**

| Klasa | Shtresa | Roli |
|---|---|---|
| `FaqjaFaturave` | prezantimi | E shfaq listën dhe faturën. I përcjell veprimet te `SherbimiFaturimit`. |
| `SherbimiFaturimit` | biznesi | Ndërfaqja e modulit dhe vëzhguesi i termineve. |
| `Fature` | biznesi | E mban gjendjen e faturës, zërat dhe pagesat. I zbaton rregullat e totalit dhe të statusit. |
| `ZeFature` | biznesi | Një rresht i faturës me nëntotalin e vet. |
| `Pagese` | biznesi | Një pagesë e bërë. |
| `StatusFature` | biznesi | Numërimi i statuseve. |
| `Sherbim` | biznesi | Një shërbim i katalogut me çmimin bazë. |
| `StrategjiCmimi` dhe tri zbatimet | biznesi | Mënyrat e llogaritjes së zbritjes. |
| `FabrikaStrategjive` | biznesi | E kthen strategjinë sipas kodit të ruajtur te fatura. |
| `DepoFaturave`, `DepoSherbimeve` | të dhënat | Leximi dhe ruajtja në MySQL. |

**S – Gjendjet.** Gjendjen e mban `Fature`: statusi, lista e zërave dhe lista e pagesave. Totali nuk mbahet si atribut, llogaritet sa herë që kërkohet.

**C – Bashkëpunimet.** Kur `SherbimiTermineve` e thërret `terminiNdryshoi` me statusin "i kryer", `SherbimiFaturimit` i merr detajet me `merrTermin`, e kërkon shërbimin bazë te `DepoSherbimeve`, e merr strategjinë nga `FabrikaStrategjive`, e krijon `Fature` dhe e ruan me `DepoFaturave`. Për veprimet nga faqja, shërbimi e bllokon faturën, e ngarkon, e thërret metodën përkatëse te `Fature` dhe e ruan.

**R – Përgjegjësitë.** `Fature` përgjigjet për rregullat që varen vetëm nga fatura: totali, mbetja, statusi, kush lejohet kur. `SherbimiFaturimit` përgjigjet për rregullat që kërkojnë të dhëna të tjera: termini i kryer, shërbimi i katalogut, një faturë për termin. Strategjitë përgjigjen vetëm për zbritjen.

**I – Ndërfaqja.** Metodat publike të `SherbimiFaturimit`, që përfshijnë shërbimet e SAD-it (seksioni 4.2). Specifikimet janë në seksionin 2.3.

**P – Vetitë.** Totali llogaritet vetëm te `Fature::totali()`, nga zërat. Rreshti i faturës, zërat dhe pagesat ruhen në një transaksion. Fatura bllokohet para çdo ndryshimi, që dy pagesa të njëkohshme të mos e kalojnë totalin.

**T – Kalimet.** Si në diagramin e gjendjeve të SAD-it (4.2). Kalimet i bëjnë `Fature::regjistroPagese` dhe `Fature::anulo`.

**R – Marrëdhëniet.** Moduli përdor `SherbimiTermineve`, `Termin`, `StatusTermini`, `DetajeTermini` dhe `VezhguesTermini` nga `business/terminet`, `GabimBiznesi` nga `business/perbashket` dhe `Depo` nga `data/perbashket`.

### 1.3 Modelet e projektimit

| Modeli | Ku është | Pse |
|---|---|---|
| **Observer** | Subjekti: `SherbimiTermineve`. Ndërfaqja: `VezhguesTermini`. Vëzhguesi: `SherbimiFaturimit`. Regjistrimi bëhet te `Aplikacioni::nis`. | Terminet nuk varen nga Faturimi. Një dëgjues i ri shtohet pa e prekur modulin Terminet. |
| **Strategy** | Ndërfaqja: `StrategjiCmimi`. Strategjitë: `CmimiStandard`, `CmimiMeSigurim`, `CmimiMeZbritje`. Konteksti: `Fature` dhe `ZeFature`. | Lloji i ri i çmimit është një klasë e re. `Fature` nuk ka asnjë `if` për llojin e çmimit. |
| **Factory** | `FabrikaStrategjive::krijo`. | Fatura e ruan vetëm kodin e llojit. Fabrika e kthen objektin e duhur në një vend të vetëm. |
| **Singleton** | `LidhjaDb::instanca`. | Të gjitha depot e ndajnë një lidhje, që një transaksion t'i përfshijë të gjitha. |

## 2. Niveli i ulët

### 2.1 Lista e paketave

| Paketa | Klasat | Përgjegjësi |
|---|---|---|
| `presentation/perbashket` | `Pamje`, `FaqjaKycjes`, `FaqjaPacienteve` | grupi |
| `presentation/terminet` | `FaqjaTermineve` | Sharr Hadri |
| `presentation/faturimi` | `FaqjaFaturave` | Jasin Krasniqi |
| `business/perbashket` | `Person`, `Pacient`, `Perdorues`, `SherbimiPacienteve`, `SherbimiAutentifikimit`, `GabimBiznesi` | grupi |
| `business/terminet` | `SherbimiTermineve`, `Termin`, `StatusTermini`, `DetajeTermini`, `Mjek`, `Specializim`, `OrarPune`, `Ore`, `VezhguesTermini` | Sharr Hadri |
| `business/faturimi` | `SherbimiFaturimit`, `Fature`, `ZeFature`, `Pagese`, `StatusFature`, `Sherbim`, `StrategjiCmimi`, `CmimiStandard`, `CmimiMeSigurim`, `CmimiMeZbritje`, `FabrikaStrategjive` | Jasin Krasniqi |
| `data/perbashket` | `LidhjaDb`, `Depo`, `DepoPacienteve`, `DepoPerdoruesve` | grupi |
| `data/terminet` | `DepoTermineve`, `DepoMjekeve` | Sharr Hadri |
| `data/faturimi` | `DepoFaturave`, `DepoSherbimeve` | Jasin Krasniqi |

Jashtë paketave janë `src/Aplikacioni.php` (konfigurimi: i krijon objektet dhe i lidh shtresat), `src/autoload.php` dhe `public/index.php` (pika e hyrjes). Këto janë punë e përbashkët.

**Rregulli i varësive në kod.** Klasat e `presentation` importojnë vetëm nga `business`. Klasat e `business` importojnë nga `business` dhe `data`. Klasat e `data` importojnë vetëm nga `data`. Vetëm `Aplikacioni` i njeh të tria shtresat, sepse ai i lidh.

### 2.2 Specifikimet e operacioneve: moduli Terminet

#### Klasa `Termin`

| Operacioni | Para-kushti | Pas-kushti |
|---|---|---|
| `iRi(pacientId, mjekId, data, oraFillimit, kohezgjatja, arsyeja): Termin` | Asnjë. | Kthehet një termin pa id, me statusin `I_CAKTUAR`. |
| `konfirmo(): void` | `statusi = I_CAKTUAR`. | `statusi = I_KONFIRMUAR`. Atributet e tjera nuk ndryshojnë. |
| `shtyj(data, oraFillimit): void` | `statusi` është `I_CAKTUAR` ose `I_KONFIRMUAR`. | `data` dhe `oraFillimit` kanë vlerat e reja. `statusi = I_CAKTUAR`. |
| `anulo(): void` | `statusi` është `I_CAKTUAR` ose `I_KONFIRMUAR`. | `statusi = I_ANULUAR`. |
| `kryej(): void` | `statusi = I_KONFIRMUAR`. | `statusi = I_KRYER`. |
| `mungo(tani): void` | `statusi = I_KONFIRMUAR` dhe `tani` nuk është para mbarimit të terminit. | `statusi = I_MUNGUAR`. |
| `mbivendosetMe(ora, kohezgjatja): bool` | `ora` është në formën "HH:MM". | Kthen të vërtetë vetëm nëse dy intervalet kanë së paku një minutë të përbashkët. Gjendja nuk ndryshon. |

Kur para-kushti nuk plotësohet, operacioni hedh `GabimBiznesi` dhe gjendja nuk ndryshon.

#### Klasa `SherbimiTermineve`

| Operacioni | Para-kushti | Pas-kushti |
|---|---|---|
| `gjejOraretELira(mjekId, data): string[]` | Mjeku ekziston. `data` është e vlefshme dhe jo në të kaluarën. | Kthehen orët e fillimit brenda orarit të punës të asaj dite që nuk mbivendosen me termin aktiv dhe që nuk kanë kaluar. Gjendja nuk ndryshon. |
| `caktoTermin(pacientId, mjekId, data, ora, arsyeja): Termin` | Pacienti dhe mjeku ekzistojnë. Koha është në të ardhmen. Termini bie i tëri brenda një intervali të orarit. Asnjë termin aktiv i mjekut nuk mbivendoset. | Në bazë ekziston një termin i ri `I_CAKTUAR`. Kthehet termini me id. Vëzhguesit nuk njoftohen. |
| `konfirmoTermin(terminId): Termin` | Termini ekziston. Para-kushti i `Termin::konfirmo`. | Statusi i ri është ruajtur. Çdo vëzhgues ka marrë `terminiNdryshoi`. |
| `shtyjTermin(terminId, data, ora): Termin` | Termini ekziston. Para-kushti i `Termin::shtyj`. Koha e re i plotëson kushtet e `caktoTermin`, pa e numëruar vetë këtë termin. | Termini ka kohën e re dhe statusin `I_CAKTUAR`. Vëzhguesit nuk njoftohen. |
| `anuloTermin(terminId): Termin` | Termini ekziston. Para-kushti i `Termin::anulo`. | Statusi `I_ANULUAR` është ruajtur. Vëzhguesit janë njoftuar. |
| `shenoSiTeKryer(terminId): Termin` | Termini ekziston. Para-kushti i `Termin::kryej`. | Statusi `I_KRYER` është ruajtur. Vëzhguesit janë njoftuar, pra fatura është krijuar. |
| `shenoSiTeMunguar(terminId): Termin` | Termini ekziston. Para-kushti i `Termin::mungo`. | Statusi `I_MUNGUAR` është ruajtur. Vëzhguesit janë njoftuar. |
| `merrTermin(terminId): DetajeTermini` | Termini ekziston. | Kthehet termini me pacientin dhe mjekun. Gjendja nuk ndryshon. |
| `regjistroVezhgues(vezhguesi): void` | Asnjë. | Vëzhguesi është në listë dhe njoftohet për çdo ndryshim të ardhshëm të statusit. |

### 2.3 Specifikimet e operacioneve: moduli Faturimi

#### Klasa `Fature`

Invarianti i klasës: `totali()` është shuma e `nentotali()` të të gjithë zërave. Fatura ka së paku një zë. `ePaguara()` nuk e kalon `totali()`.

| Operacioni | Para-kushti | Pas-kushti |
|---|---|---|
| `eRe(numri, terminId, pacientId, dataLeshimit, sherbimiBaze, strategjia): Fature` | Asnjë. | Kthehet një faturë pa id, `E_HAPUR`, me një zë për shërbimin bazë, me sasi 1 dhe zbritje sipas strategjisë. `llojiCmimit` është kodi i strategjisë. |
| `shtoZe(sherbimi, sasia, strategjia): void` | `statusi = E_HAPUR`. `sasia >= 1`. | Fatura ka një zë më shumë, me çmimin bazë të shërbimit dhe zbritjen sipas strategjisë. |
| `hiqZe(zeId): void` | `statusi = E_HAPUR`. Fatura ka më shumë se një zë. Zëri me këtë id është në faturë. | Zëri nuk është më në faturë. |
| `ndryshoLlojinECmimit(strategjia): void` | `statusi = E_HAPUR`. | `llojiCmimit` është kodi i strategjisë. Zbritja e çdo zëri është llogaritur sërish me të. |
| `regjistroPagese(shuma, menyra, data): void` | `statusi` është `E_HAPUR` ose `PJESERISHT_E_PAGUAR`. `0 < shuma <= mbetja()`. `menyra` është një nga mënyrat e njohura. | Fatura ka një pagesë më shumë. `statusi = E_PAGUAR` nëse `mbetja() = 0`, përndryshe `PJESERISHT_E_PAGUAR`. |
| `anulo(): float` | `statusi` është `E_HAPUR` ose `PJESERISHT_E_PAGUAR`. | `statusi = E_ANULUAR`. Kthehet `ePaguara()`, shuma për rimbursim. |
| `totali(): float` | Asnjë. | Kthen shumën e nëntotaleve të zërave, të rrumbullakuar në dy shifra. Gjendja nuk ndryshon. |
| `mbetja(): float` | Asnjë. | Kthen `totali() - ePaguara()`. Gjendja nuk ndryshon. |

Kur para-kushti nuk plotësohet, operacioni hedh `GabimBiznesi` dhe gjendja nuk ndryshon.

#### Ndërfaqja `StrategjiCmimi`

| Operacioni | Para-kushti | Pas-kushti |
|---|---|---|
| `zbritja(cmimiNjesi, sasia): float` | `cmimiNjesi >= 0`, `sasia >= 1`. | Kthen zbritjen në euro, mes 0 dhe `cmimiNjesi * sasia`. `CmimiStandard` kthen 0, `CmimiMeSigurim` 40%, `CmimiMeZbritje` 10%. |

#### Klasa `SherbimiFaturimit`

| Operacioni | Para-kushti | Pas-kushti |
|---|---|---|
| `terminiNdryshoi(termini, statusiIRi): void` | Asnjë. | Nëse `statusiIRi = I_KRYER`, është thirrur `krijoFaturePerTermin`. Përndryshe asgjë nuk ndryshon. |
| `krijoFaturePerTermin(terminId): Fature` | Termini është `I_KRYER`. Termini nuk ka faturë. Specializimi i mjekut ka shërbim bazë. | Në bazë ekziston një faturë `E_HAPUR` për terminin, me numër unik të formës `F-VVVV-NNNNN`. Lloji është `me_sigurim` nëse pacienti ka sigurim, përndryshe `standard`. |
| `shtoZe(faturaId, sherbimId, sasia): Fature` | Fatura dhe shërbimi ekzistojnë. Para-kushti i `Fature::shtoZe`. | Zëri i ri dhe totali i ri janë ruajtur në të njëjtin transaksion. |
| `regjistroPagese(faturaId, shuma, menyra): Fature` | Fatura ekziston. Para-kushti i `Fature::regjistroPagese`. | Pagesa dhe statusi i ri janë ruajtur në të njëjtin transaksion. |
| `anuloFature(faturaId): float` | Fatura ekziston. Para-kushti i `Fature::anulo`. | Statusi `E_ANULUAR` është ruajtur. Kthehet shuma për rimbursim. |
| `borxhiIPacientit(pacientId): float` | Asnjë. | Kthen shumën e mbetjeve të faturave `E_HAPUR` dhe `PJESERISHT_E_PAGUAR` të pacientit. Gjendja nuk ndryshon. |

## 3. Hartimi ndërmjet modeleve

### 3.1 Nga modeli konceptual te klasat dhe tabelat

| Koncepti | Klasa | Tabela | Shënim |
|---|---|---|---|
| Person | `Person` (abstrakte) | – | Atributet e saj janë kolona te `pacient` dhe `mjek`. |
| Pacient | `Pacient` | `pacient` | |
| Mjek | `Mjek` | `mjek` | |
| Specializim | `Specializim` | `specializim` | |
| OrarPune | `OrarPune` | `orar_pune` | |
| Termin | `Termin` | `termin` | Statusi është numërimi `StatusTermini`. |
| Sherbim | `Sherbim` | `sherbim` | Ka edhe `eshteBaze`: çdo specializim ka një shërbim bazë (kontrolli), që vendoset vetë te fatura. Vendim dizajni. |
| Fature | `Fature` | `fature` | Statusi është numërimi `StatusFature`. `totali` ruhet në tabelë, por në klasë llogaritet. |
| ZeFature | `ZeFature` | `ze_fature` | |
| Pagese | `Pagese` | `pagese` | |

Klasat që nuk vijnë nga modeli konceptual janë klasa dizajni: shërbimet, depot, faqet, strategjitë, fabrika, `DetajeTermini`, `VezhguesTermini`, `Ore`.

Asociacionet e modelit konceptual realizohen kështu:

| Asociacioni | Realizimi |
|---|---|
| Person – Pacient, Mjek (trashëgimi) | `Pacient extends Person`, `Mjek extends Person`. |
| Fature – ZeFature (agregim) | Lista `zerat` brenda `Fature`. |
| Fature – Pagese | Lista `pagesat` brenda `Fature`. |
| Mjek – Specializim | Atributi `specializimi` te `Mjek`. |
| Termin – Pacient, Mjek | Atributet `pacientId` dhe `mjekId`. Objektet e plota jepen nga `DetajeTermini`. |
| Termin – Fature | Atributi `terminId` te `Fature`, unik në tabelë. |
| ZeFature – Sherbim | Atributi `sherbimId` te `ZeFature`. |

### 3.2 Nga modulet e SAD-it te paketat

| Moduli në SAD | Paketat |
|---|---|
| Terminet | `presentation/terminet`, `business/terminet`, `data/terminet` |
| Faturimi | `presentation/faturimi`, `business/faturimi`, `data/faturimi` |
| Pjesa e përbashkët | `presentation/perbashket`, `business/perbashket`, `data/perbashket` |

Çdo shërbim i ndërfaqes së modulit në SAD është një metodë publike me të njëjtin emër te `SherbimiTermineve` ose `SherbimiFaturimit`.

## 4. Arsyetimi i dizajnit të detajuar

**Rregullat te objektet, bashkërendimi te shërbimet.** `Termin` dhe `Fature` i zbatojnë vetë rregullat e veta. Kështu rregullat testohen pa bazë të dhënash (`tests/testo.php`) dhe nuk mund të anashkalohen nga një shërbim tjetër.

**Depot kthejnë rreshta, jo objekte.** Po të kthenin objekte `Termin`, shtresa e të dhënave do të varej nga shtresa e biznesit dhe rregulli i shtresave do të shkelej. Çmimi janë metodat `ngaRreshti` dhe `siRresht` te klasat e biznesit.

**Njoftimi pas transaksionit.** Vëzhguesit njoftohen pasi statusi i terminit të jetë ruajtur. Kështu Faturimi e sheh gjithmonë gjendjen e vërtetë kur e thërret `merrTermin`.

**Bllokimi i mjekut në vend të një kufizimi unik.** Një kufizim unik mbi `(mjek_id, data, ora_fillimit)` nuk i kap terminet që mbivendosen pjesërisht dhe do t'i pengonte terminet e anuluara. Bllokimi i rreshtit të mjekut i rendit caktimet njërin pas tjetrit dhe e lë rregullin në shtresën e biznesit.

**Totali llogaritet, nuk mbahet.** Po të ishte atribut që përditësohet me dorë, një gabim në një metodë do ta prishte. Duke e llogaritur nga zërat, skenari S3 përmbushet nga vetë ndërtimi i klasës.

**Fatura ruhet si tërësi.** `DepoFaturave::ruaj` e ruan rreshtin, zërat dhe pagesat në një transaksion. Është më e thjeshtë se ruajtja e veçantë e çdo pjese dhe e garanton përputhjen mes tyre.

**Strategjia zgjidhet nga kodi i ruajtur.** Fatura e ruan vetëm kodin e llojit të çmimit, kurse `FabrikaStrategjive` e kthen objektin. Lloji i ri kërkon një klasë të re dhe një rresht në fabrikë.

**Alternativa të refuzuara.** Një klasë e vetme `Fature` me `switch` për llojin e çmimit do të ishte më e shkurtër, por çdo lloj i ri do ta ndryshonte klasën. Thirrja e drejtpërdrejtë e Faturimit nga `SherbimiTermineve` do të ishte më e thjeshtë se Observer, por do ta bënte modulin Terminet të varur nga Faturimi dhe varësia do të bëhej rrethore.

## 5. Fjalori

| Termi | Kuptimi |
|---|---|
| Termin | Takimi i caktuar mes një pacienti dhe një mjeku në një datë dhe orë. |
| Termin aktiv | Termin me statusin "i caktuar" ose "i konfirmuar". E zë orarin e mjekut. |
| Orar i lirë | Orë fillimi brenda orarit të punës që nuk mbivendoset me asnjë termin aktiv. |
| Orar pune | Interval kohor në një ditë të javës kur mjeku pranon pacientë. |
| Mbivendosje | Dy termine të të njëjtit mjek që kanë së paku një minutë të përbashkët. |
| Shërbim | Punë mjekësore me çmim në katalogun e klinikës. |
| Shërbim bazë | Shërbimi i kontrollit të një specializimi. Vendoset vetë si zëri i parë i faturës. |
| Faturë | Dokumenti që tregon sa i detyrohet pacienti klinikës për një termin të kryer. |
| Zë i faturës | Një rresht i faturës: shërbimi, sasia, çmimi dhe zbritja. |
| Nëntotal | Çmimi për njësi herë sasia, minus zbritja e zërit. |
| Total | Shuma e nëntotaleve të të gjithë zërave. |
| Mbetja | Totali minus pagesat e bëra. |
| Borxhi i pacientit | Shuma e mbetjeve të faturave të papaguara të një pacienti. |
| Lloji i çmimit | Mënyra e llogaritjes së zbritjes: standard, me sigurim, me zbritje. |
| Rimbursim | Kthimi i pagesave të bëra kur fatura anulohet. |
| Depo | Klasë e shtresës së të dhënave që e lexon dhe e ruan një lloj të dhënash (repository). |
| Shërbim i modulit | Klasa që e paraqet ndërfaqen e një moduli në shtresën e biznesit. |
| Vëzhgues | Objekt që njoftohet kur ndryshon statusi i një termini (Observer). |
| Strategji | Objekt që e llogarit zbritjen për një lloj çmimi (Strategy). |
| Para-kusht | Çfarë duhet të jetë e vërtetë para thirrjes së një operacioni. |
| Pas-kusht | Çfarë është e vërtetë pas përfundimit të suksesshëm të operacionit. |
