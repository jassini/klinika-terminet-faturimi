# Dokumenti i arkitekturës (SAD)

**Projekti:** Sistemi për menaxhimin e termineve dhe faturimit në klinikë private
**Lënda:** Dizajni i Sistemit të Softuerit, UBT, 2026

## 1. Përmbledhja e produktit

**Vizioni.** Shumë klinika të vogla i mbajnë terminet në fletore dhe faturat i shkruajnë me dorë. Kjo sjell termine të dyfishta dhe gabime në fatura. Sistemi ynë është aplikacion ueb për recepsionin: nuk lejon dy termine në të njëjtin orar, e krijon faturën vetë kur termini kryhet dhe e ndjek pagesën.

**Palët e interesuara.**

| Pala | Çka do |
|---|---|
| Recepsionisti | Të caktojë termine dhe të lëshojë fatura shpejt |
| Mjeku | Ta shohë orarin e vet |
| Pacienti | Termin të sigurt dhe faturë të saktë |
| Pronari i klinikës | Të hyra të sakta, pa borxhe të harruara |

**Tregu.** Klinika private në Kosovë me 3 deri në 15 mjekë.

**Kërkesat funksionale.**

| Kodi | Kërkesa | Moduli |
|---|---|---|
| KF1 | Shfaqen oraret e lira të një mjeku për një datë | Terminet |
| KF2 | Caktohet termin për pacientin | Terminet |
| KF3 | Refuzohet termini që përplaset me një tjetër ose del jashtë orarit | Terminet |
| KF4 | Termini konfirmohet, shtyhet, anulohet, kryhet ose shënohet i munguar | Terminet |
| KF5 | Kur termini kryhet, krijohet fatura vetë | Faturimi |
| KF6 | Shtohen ose hiqen shërbime nga fatura | Faturimi |
| KF7 | Çmimi llogaritet: standard, me sigurim ose me zbritje | Faturimi |
| KF8 | Fatura paguhet me një ose disa pagesa | Faturimi |
| KF9 | Fatura anulohet dhe pagesat kthehen | Faturimi |

**Kërkesat jofunksionale.**

| Kodi | Kërkesa |
|---|---|
| KJF1 | Dy recepsionistë nuk mund ta zënë të njëjtin orar në të njëjtën kohë |
| KJF2 | Oraret e lira shfaqen brenda 1 sekonde |
| KJF3 | Totali i faturës është gjithmonë sa shuma e zërave |
| KJF4 | Një lloj i ri çmimi shtohet pa ndryshuar kodin ekzistues |

## 2. Stili arkitekturor

Zgjodhëm **stilin shtresor** me tri shtresa:

| Shtresa | Çka bën |
|---|---|
| `presentation` | Faqet dhe format |
| `business` | Rregullat e klinikës |
| `data` | Ruajtja dhe leximi nga MySQL |

**Rregulli:** çdo shtresë thërret vetëm shtresën poshtë saj. Faqja nuk e prek bazën drejtpërdrejt.

**Pse ky stil:**
- Secili anëtar punon në modulin e vet nëpër të tria shtresat, pa e penguar tjetrin.
- Rregullat janë vetëm në një vend, në shtresën `business`.
- Pamja ose baza mund të ndryshohen pa i prekur rregullat.

**Ku janë modulet:**

| Shtresa | Terminet | Faturimi | E përbashkët |
|---|---|---|---|
| presentation | `presentation/terminet` | `presentation/faturimi` | `presentation/perbashket` |
| business | `business/terminet` | `business/faturimi` | `business/perbashket` |
| data | `data/terminet` | `data/faturimi` | `data/perbashket` |

## 3. Modelet arkitekturore

### 3.1 Modeli statik: paketat

```mermaid
flowchart TB
    subgraph P["presentation"]
        PT["terminet"]
        PF["faturimi"]
    end
    subgraph B["business"]
        BT["terminet"]
        BF["faturimi"]
        BP["perbashket"]
    end
    subgraph D["data"]
        DT["terminet"]
        DF["faturimi"]
    end
    DB[("MySQL")]

    PT --> BT
    PF --> BF
    BF -->|"merrTermin"| BT
    BT --> BP
    BF --> BP
    BT --> DT
    BF --> DF
    DT --> DB
    DF --> DB
```

Shigjetat shkojnë vetëm poshtë. Moduli Faturimi e përdor modulin Terminet, por jo anasjelltas.

### 3.2 Modeli dinamik: termini kryhet dhe krijohet fatura

```mermaid
sequenceDiagram
    actor R as Recepsionisti
    participant T as Terminet
    participant F as Faturimi
    participant DB as Baza

    R->>T: shenoSiTeKryer(terminId)
    T->>DB: ruaj statusin "i kryer"
    T->>F: terminiNdryshoi(termini)
    F->>T: merrTermin(terminId)
    T-->>F: pacienti dhe mjeku
    F->>F: llogarit çmimin
    F->>DB: ruaj faturën
    T-->>R: "Termini u krye. Fatura u krijua."
```

## 4. DeSCRIPTR

**De – Dekompozimi.** Sistemi ka dy module: **Terminet** (Sharr Hadri) dhe **Faturimi** (Jasin Krasniqi). Pacientët, kyçja dhe lidhja me bazën janë pjesë e përbashkët, jo modul.

### 4.1 Moduli Terminet

**S – Gjendjet.** Çdo termin ka një status: i caktuar, i konfirmuar, i kryer, i anuluar, i munguar.

**C – Bashkëpunimet.** Faqja e thërret modulin. Moduli e ruan terminin në bazë. Pas çdo ndryshimi statusi e njofton Faturimin.

**R – Përgjegjësitë.** Mban mjekët, oraret dhe terminet. Kontrollon që terminet të mos përplasen dhe që të jenë brenda orarit.

**I – Ndërfaqja.**

| Shërbimi | Para-kushti | Pas-kushti |
|---|---|---|
| `gjejOraretELira(mjekId, data)` | Mjeku ekziston, data nuk ka kaluar | Kthehen orët e lira |
| `caktoTermin(...)` | Ora është brenda orarit dhe e lirë | Krijohet termin "i caktuar" |
| `konfirmoTermin(id)` | Termini është "i caktuar" | Termini bëhet "i konfirmuar" |
| `shenoSiTeKryer(id)` | Termini është "i konfirmuar" | Termini bëhet "i kryer", Faturimi njoftohet |
| `anuloTermin(id)` | Termini është "i caktuar" ose "i konfirmuar" | Termini bëhet "i anuluar" |
| `merrTermin(id)` | Termini ekziston | Kthehet termini me pacientin dhe mjekun |

Kërkon nga të tjerët: ruajtjen në bazë dhe të dhënat e pacientit.

**P – Vetitë.** Dy caktime për të njëjtin orar nuk mund të kalojnë njëkohësisht. Oraret e lira kthehen nën 1 sekondë.

**T – Kalimet.**

```mermaid
stateDiagram-v2
    [*] --> iCaktuar : caktoTermin
    iCaktuar --> iKonfirmuar : konfirmoTermin
    iKonfirmuar --> iCaktuar : shtyjTermin
    iCaktuar --> iAnuluar : anuloTermin
    iKonfirmuar --> iAnuluar : anuloTermin
    iKonfirmuar --> iKryer : shenoSiTeKryer
    iKonfirmuar --> iMunguar : shenoSiTeMunguar
```

**R – Marrëdhëniet.** Përdor `data/terminet` dhe pjesën e përbashkët. Nuk varet nga Faturimi.

### 4.2 Moduli Faturimi

**S – Gjendjet.** Çdo faturë ka një status: e hapur, pjesërisht e paguar, e paguar, e anuluar.

**C – Bashkëpunimet.** Terminet e njoftojnë kur kryhet një termin. Faturimi i merr të dhënat e terminit dhe e krijon faturën. Faqja e thërret për zëra, pagesa dhe anulim.

**R – Përgjegjësitë.** Mban shërbimet, faturat, zërat dhe pagesat. Llogarit totalin dhe e ndryshon statusin sipas pagesave.

**I – Ndërfaqja.**

| Shërbimi | Para-kushti | Pas-kushti |
|---|---|---|
| `krijoFaturePerTermin(terminId)` | Termini është "i kryer" dhe s'ka faturë | Krijohet faturë "e hapur" |
| `shtoZe(faturaId, sherbimId, sasia)` | Fatura është "e hapur" | Shtohet zëri, totali llogaritet prapë |
| `ndryshoLlojinECmimit(faturaId, lloji)` | Fatura është "e hapur" | Totali llogaritet me llojin e ri |
| `regjistroPagese(faturaId, shuma)` | Shuma nuk e kalon mbetjen | Statusi bëhet "pjesërisht e paguar" ose "e paguar" |
| `anuloFature(faturaId)` | Fatura nuk është paguar plotësisht | Statusi bëhet "e anuluar", kthehet shuma e paguar |

Kërkon nga Terminet: `merrTermin` dhe njoftimin kur kryhet termini.

**P – Vetitë.** Totali llogaritet vetëm në një vend. Lloji i ri i çmimit shtohet me një klasë të re.

**T – Kalimet.**

```mermaid
stateDiagram-v2
    [*] --> eHapur : krijoFaturePerTermin
    eHapur --> pjeserishtEPaguar : pagesë e pjesshme
    eHapur --> ePaguar : pagesë e plotë
    pjeserishtEPaguar --> ePaguar : pagesë e plotë
    eHapur --> eAnuluar : anuloFature
    pjeserishtEPaguar --> eAnuluar : anuloFature
```

**R – Marrëdhëniet.** Përdor modulin Terminet dhe `data/faturimi`.

## 5. Atributet e cilësisë

### 5.1 Pema e dobisë

Vlerësimi është (rëndësia, vështirësia): H e lartë, M e mesme, L e ulët.

| Atributi | Skenari | Moduli | Vlerësimi |
|---|---|---|---|
| Besueshmëria | S1: Dy recepsionistë e zënë të njëjtin orar njëkohësisht. Regjistrohet vetëm një termin. | Terminet | (H, H) |
| Performanca | S2: Oraret e lira kthehen brenda 1 sekonde. | Terminet | (M, M) |
| Saktësia | S3: Pas çdo ndryshimi, totali i faturës është sa shuma e zërave. | Faturimi | (H, M) |
| Modifikueshmëria | S4: Lloji i ri i çmimit shtohet pa ndryshuar klasat ekzistuese. | Faturimi | (M, L) |

### 5.2 Skenari S1 në detaje

| Pjesa | Përshkrimi |
|---|---|
| Burimi | Dy recepsionistë |
| Stimuli | Të dy e caktojnë të njëjtin mjek, datë dhe orë në të njëjtën kohë |
| Përgjigja | I pari e merr terminin, i dyti merr mesazhin "Orari sapo u zu" |
| Masa | Për atë orar ka gjithmonë vetëm një termin |

**Si zgjidhet:** gjatë caktimit, moduli e bllokon mjekun në bazë derisa të mbarojë ruajtja. Kërkesa e dytë pret dhe pastaj e gjen orarin të zënë.

## 6. Hartimi ndërmjet modeleve

| Koncepti (modeli konceptual) | Moduli | Paketat |
|---|---|---|
| Mjek, Specializim, OrarPune, Termin | Terminet | `*/terminet` |
| Sherbim, Fature, ZeFature, Pagese | Faturimi | `*/faturimi` |
| Person, Pacient | E përbashkët | `*/perbashket` |

Lidhja Termin–Fature e modelit konceptual realizohet me shërbimin `merrTermin` dhe me njoftimin kur kryhet termini. Statuset e terminit dhe të faturës janë gjendjet S dhe kalimet T të moduleve.

## 7. Arsyetimi

**Problemi.** Dy studentë duhet të punojnë paralelisht në dy module që bashkëpunojnë, dhe rregullat e klinikës nuk duhet të anashkalohen.

**Kufizimet.** Stili duhet të jetë njëri nga katër stilet e pranuara. Dy anëtarë, pra dy module. Njohim PHP dhe MySQL.

**Alternativat.**

| Alternativa | Pse nuk u zgjodh |
|---|---|
| Event-driven | Faturimit i duhen edhe pyetje direkte te Terminet, jo vetëm ngjarje |
| Shared-data | Faturimi do ta lexonte bazën e termineve direkt dhe do t'i anashkalonte rregullat |
| Pipe-and-filter | Sistemi ynë është ndërveprues, jo përpunim i të dhënave hap pas hapi |
| Laravel (MVC) | Lejon që faqja ta prekë bazën direkt, gjë që e prish rregullin e shtresave |

**Vendimi.** Stili shtresor në PHP pa framework, me MySQL. Për lidhjen mes moduleve përdorëm **Observer**: Terminet e njoftojnë Faturimin pa e njohur atë. Për llogaritjen e çmimit përdorëm **Strategy**: çdo lloj çmimi është klasë më vete.
