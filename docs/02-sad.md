# Dokumenti i arkitekturës së softuerit (SAD)

**Projekti:** Sistemi për menaxhimin e termineve dhe faturimit në klinikë private
**Lënda:** Dizajni i Sistemit të Softuerit, UBT, 2026

## 1. Përmbledhja e produktit

### 1.1 Vizioni

Klinikat private të vogla shpesh i mbajnë terminet në fletore ose në Excel, kurse faturat i shkruajnë me dorë. Kjo sjell termine të dyfishta te i njëjti mjek, fatura me totale të gabuara dhe borxhe që harrohen.

Produkti është një aplikacion ueb për recepsionin e klinikës. Ai e bën të pamundur caktimin e dy termineve në të njëjtin orar, e krijon faturën vetë sapo të kryhet termini dhe e ndjek pagesën e saj deri në fund.

### 1.2 Palët e interesuara

| Pala | Interesi |
|---|---|
| Recepsionisti | Përdoruesi kryesor. Cakton termine, lëshon fatura, regjistron pagesa. I duhet shpejtësi dhe pak klikime. |
| Mjeku | E sheh orarin e vet ditor dhe e shënon terminin si të kryer. |
| Pacienti | Nuk e përdor sistemin drejtpërdrejt. Përfiton termin të sigurt dhe faturë të saktë. |
| Pronari i klinikës | Do të hyra të sakta dhe pa borxhe të humbura. |
| Ekipi zhvillues | Dy studentë. Secili duhet ta zhvillojë modulin e vet pa e penguar tjetrin. |
| Profesoresha e lëndës | E vlerëson përputhjen e kodit me modelet. |

### 1.3 Tregu i synuar

Poliklinika private në Kosovë me 3 deri në 15 mjekë dhe një ose dy recepsionistë, që nuk kanë buxhet për sisteme të mëdha spitalore.

### 1.4 Kërkesat funksionale

| Kodi | Kërkesa | Moduli |
|---|---|---|
| KF1 | Sistemi i tregon oraret e lira të një mjeku për një datë. | Terminet |
| KF2 | Recepsionisti cakton termin për një pacient te një mjek. | Terminet |
| KF3 | Sistemi e refuzon terminin që mbivendoset me një tjetër ose bie jashtë orarit të punës. | Terminet |
| KF4 | Termini mund të konfirmohet, shtyhet, anulohet, shënohet i kryer ose i munguar. | Terminet |
| KF5 | Kur termini kryhet, sistemi e krijon faturën vetë. | Faturimi |
| KF6 | Recepsionisti shton ose heq shërbime nga fatura e hapur. | Faturimi |
| KF7 | Sistemi e llogarit totalin sipas llojit të çmimit: standard, me sigurim, me zbritje. | Faturimi |
| KF8 | Fatura paguhet me një ose disa pagesa. | Faturimi |
| KF9 | Fatura mund të anulohet. Pagesat e bëra rimbursohen. | Faturimi |
| KF10 | Sistemi e tregon borxhin e papaguar të një pacienti. | Faturimi |

### 1.5 Kërkesat jofunksionale

| Kodi | Kërkesa |
|---|---|
| KJF1 | Dy përdorues të njëkohshëm nuk mund ta zënë të njëjtin orar. |
| KJF2 | Oraret e lira kthehen brenda 1 sekonde. |
| KJF3 | Totali i faturës është gjithmonë i barabartë me shumën e zërave të saj. |
| KJF4 | Një lloj i ri çmimi shtohet pa ndryshuar kodin ekzistues. |

## 2. Stili arkitekturor

### 2.1 Stili i zgjedhur: shtresor

Sistemi ndahet në tri shtresa:

| Shtresa | Përgjegjësia | Çfarë nuk bën |
|---|---|---|
| Prezantimi (`presentation`) | Faqet dhe format. I lexon të dhënat nga përdoruesi dhe e shfaq rezultatin. | Nuk përmban rregulla biznesi dhe nuk e prek bazën e të dhënave. |
| Logjika e biznesit (`business`) | Rregullat e klinikës: mbivendosjet, gjendjet, llogaritja e çmimit. | Nuk prodhon HTML dhe nuk shkruan SQL. |
| Qasja në të dhëna (`data`) | Ruajtja dhe leximi nga MySQL. | Nuk merr asnjë vendim biznesi. |

**Rregulli i varësive:** një shtresë thërret vetëm shtresën drejtpërdrejt poshtë saj. Prezantimi thërret vetëm biznesin, biznesi thërret vetëm të dhënat. Asnjë shtresë nuk thërret lart.

Që rregulli të mos shkelet, shtresa e të dhënave kthen rreshta të thjeshtë (vargje asociative) dhe nuk i njeh klasat e biznesit. Objektet e fushës së problemit ndërtohen në shtresën e biznesit.

### 2.2 Pse ky stil

- **Ndarja e punës.** Çdo modul është një prerje vertikale nëpër tri shtresat, kështu që secili anëtar punon në paketat e veta dhe konfliktet në Git janë të rralla.
- **Rregullat në një vend.** Rregullat si "nuk ka dy termine në të njëjtin orar" jetojnë vetëm në shtresën e biznesit. Kjo i shërben KJF1 dhe KJF3.
- **Ndryshimi i izoluar.** Pamja e faqeve ose baza e të dhënave mund të ndryshohen pa prekur rregullat. Kjo i shërben KJF4.
- **Madhësia e sistemit.** Sistemi është i vogël dhe punon në një server. Stilet e shpërndara do të shtonin punë pa dobi.

### 2.3 Ku vendoset çdo modul

Moduli është një funksionalitet që kalon nëpër të tria shtresat. Anëtari i shkruan klasat e modulit të vet në çdo shtresë.

| Shtresa | Moduli Terminet (anëtari 1) | Moduli Faturimi (anëtari 2) | E përbashkët (grupi) |
|---|---|---|---|
| `presentation` | `presentation/terminet` | `presentation/faturimi` | `presentation/perbashket` (pamja bazë, kyçja) |
| `business` | `business/terminet` | `business/faturimi` | `business/perbashket` (Person, Pacient, autentifikimi) |
| `data` | `data/terminet` | `data/faturimi` | `data/perbashket` (lidhja me bazën, pacientët) |

## 3. Modelet arkitekturore

### 3.1 Modeli statik: diagrami i paketave

```mermaid
flowchart TB
    subgraph P["Shtresa e prezantimit"]
        PT["presentation/terminet"]
        PF["presentation/faturimi"]
        PP["presentation/perbashket"]
    end
    subgraph B["Shtresa e logjikës së biznesit"]
        BT["business/terminet"]
        BF["business/faturimi"]
        BP["business/perbashket"]
    end
    subgraph D["Shtresa e qasjes në të dhëna"]
        DT["data/terminet"]
        DF["data/faturimi"]
        DP["data/perbashket"]
    end
    DB[("MySQL")]

    PT --> BT
    PF --> BF
    PP --> BP
    BF -->|"merrTermin, regjistroVezhgues"| BT
    BT --> BP
    BF --> BP
    BT --> DT
    BF --> DF
    BP --> DP
    DT --> DP
    DF --> DP
    DP --> DB
```

Shigjeta tregon varësinë "përdor". Të gjitha shigjetat mes shtresave shkojnë poshtë. E vetmja varësi mes dy moduleve është brenda shtresës së biznesit: Faturimi i përdor shërbimet e Termineve. Terminet nuk varen nga Faturimi.

### 3.2 Modeli dinamik: kryerja e terminit dhe krijimi i faturës

Diagrami tregon ndërveprimin e dy moduleve kur mjeku ose recepsionisti e shënon terminin si të kryer.

```mermaid
sequenceDiagram
    actor R as Recepsionisti
    participant PT as presentation/terminet
    participant BT as business/terminet
    participant DT as data/terminet
    participant BF as business/faturimi
    participant DF as data/faturimi

    R->>PT: shëno terminin si të kryer
    PT->>BT: shenoSiTeKryer(terminId)
    BT->>DT: gjejSipasId(terminId)
    DT-->>BT: rreshti i terminit
    BT->>BT: kontrollo që statusi është "i konfirmuar"
    BT->>DT: ruajStatusin(terminId, "i kryer")
    BT->>BF: terminiNdryshoi(termini, "i kryer")
    Note over BT,BF: Terminet e njohin vetëm ndërfaqen VezhguesTermini
    BF->>BT: merrTermin(terminId)
    BT-->>BF: termini me pacientin dhe mjekun
    BF->>BF: zgjidh strategjinë e çmimit dhe llogarit totalin
    BF->>DF: ruajFaturen(fatura, zërat)
    DF-->>BF: numri i faturës
    BT-->>PT: termini i përditësuar
    PT-->>R: "Termini u krye. Fatura u krijua."
```

## 4. DeSCRIPTR

### 4.1 Dekompozimi (De)

Sistemi ndahet në dy module funksionale dhe një pjesë të përbashkët.

| Njësia | Përgjegjësia | Përgjegjësi |
|---|---|---|
| Moduli Terminet | Oraret e mjekëve dhe cikli jetësor i terminit. | anëtari 1 |
| Moduli Faturimi | Faturat, çmimet dhe pagesat. | anëtari 2 |
| Pjesa e përbashkët | Pacientët, autentifikimi, konfigurimi, lidhja me bazën. Nuk llogaritet si modul. | i gjithë grupi |

### 4.2 Moduli Terminet

**S – Gjendjet e dukshme nga jashtë**

Gjendja e modulit është bashkësia e termineve, secili me një status: `i caktuar`, `i konfirmuar`, `i kryer`, `i anuluar`, `i munguar`. Nga jashtë shihet edhe nëse një orar i një mjeku është i lirë apo i zënë.

**C – Bashkëpunimet**

| Kush | Çfarë bën | Kur |
|---|---|---|
| `presentation/terminet` | I thërret shërbimet e modulit. | Sa herë që recepsionisti vepron në faqe. |
| `data/terminet` | I ruan dhe i lexon terminet dhe oraret. | Në çdo operacion. |
| `business/perbashket` | E vërteton që pacienti ekziston. | Gjatë caktimit të terminit. |
| Vëzhguesit e regjistruar (Faturimi) | Njoftohen për ndryshimin e statusit. | Pas çdo ndryshimi të suksesshëm të statusit. |

**R – Përgjegjësitë**

- Të dhënat: mjekët, specializimet, oraret e punës, terminet.
- Sjellja: gjen oraret e lira, e ndalon mbivendosjen, i zbaton kalimet e lejuara të statusit, i njofton vëzhguesit.

**I – Ndërfaqja**

Shërbimet e ofruara:

| Shërbimi | Para-kushti | Pas-kushti |
|---|---|---|
| `gjejOraretELira(mjekId, data)` | Mjeku ekziston. Data nuk është në të kaluarën. | Kthehen intervalet brenda orarit të punës që nuk kanë termin aktiv. Gjendja nuk ndryshon. |
| `caktoTermin(pacientId, mjekId, data, ora, arsyeja)` | Pacienti dhe mjeku ekzistojnë. Intervali është brenda orarit të punës. Mjeku nuk ka termin aktiv që mbivendoset. | Ekziston një termin i ri me statusin `i caktuar`. Intervali nuk është më i lirë. |
| `konfirmoTermin(terminId)` | Termini ekziston dhe është `i caktuar`. | Statusi është `i konfirmuar`. Vëzhguesit janë njoftuar. |
| `shtyjTermin(terminId, data, ora)` | Termini është `i caktuar` ose `i konfirmuar`. Intervali i ri është i lirë dhe brenda orarit. | Termini ka datën dhe orën e re dhe statusin `i caktuar`. Intervali i vjetër është i lirë. |
| `anuloTermin(terminId)` | Termini është `i caktuar` ose `i konfirmuar`. | Statusi është `i anuluar`. Intervali është i lirë. Vëzhguesit janë njoftuar. |
| `shenoSiTeKryer(terminId)` | Termini është `i konfirmuar`. | Statusi është `i kryer`. Vëzhguesit janë njoftuar. |
| `shenoSiTeMunguar(terminId)` | Termini është `i konfirmuar` dhe koha e tij ka kaluar. | Statusi është `i munguar`. Vëzhguesit janë njoftuar. |
| `merrTermin(terminId)` | Termini ekziston. | Kthehet termini me pacientin, mjekun dhe specializimin. Gjendja nuk ndryshon. |
| `regjistroVezhgues(vezhguesi)` | Vëzhguesi e zbaton ndërfaqen `VezhguesTermini`. | Vëzhguesi njoftohet për çdo ndryshim të ardhshëm të statusit. |

Shërbimet e kërkuara:

| Shërbimi | Nga kush |
|---|---|
| Ruajtja dhe leximi i termineve, orareve dhe mjekëve | `data/terminet` |
| `gjejPacientin(pacientId)` | `business/perbashket` |
| `terminiNdryshoi(termini, statusiIRi)` | çdo vëzhgues i regjistruar (ndërfaqja `VezhguesTermini`) |

**P – Vetitë**

- Besueshmëria: caktimi bëhet brenda një transaksioni, kështu që dy kërkesa të njëkohshme për të njëjtin orar përfundojnë me vetëm një termin.
- Performanca: `gjejOraretELira` kthehet brenda 1 sekonde me 10 000 termine në bazë.
- Moduli nuk e di kush e dëgjon. Shtimi i një vëzhguesi të ri nuk kërkon ndryshim në këtë modul.

**T – Kalimet mes gjendjeve**

```mermaid
stateDiagram-v2
    [*] --> iCaktuar : caktoTermin
    iCaktuar --> iKonfirmuar : konfirmoTermin
    iKonfirmuar --> iCaktuar : shtyjTermin
    iCaktuar --> iCaktuar : shtyjTermin
    iCaktuar --> iAnuluar : anuloTermin
    iKonfirmuar --> iAnuluar : anuloTermin
    iKonfirmuar --> iKryer : shenoSiTeKryer
    iKonfirmuar --> iMunguar : shenoSiTeMunguar
    iKryer --> [*]
    iAnuluar --> [*]
    iMunguar --> [*]
```

**R – Marrëdhëniet**

- Përdor `data/terminet` dhe `business/perbashket`.
- Përdoret nga `presentation/terminet` dhe nga moduli Faturimi.
- Nuk varet nga moduli Faturimi. E njeh vetëm ndërfaqen `VezhguesTermini`, të cilën e përcakton vetë.

### 4.3 Moduli Faturimi

**S – Gjendjet e dukshme nga jashtë**

Gjendja e modulit është bashkësia e faturave, secila me një status: `e hapur`, `pjesërisht e paguar`, `e paguar`, `e anuluar`. Nga jashtë shihet edhe borxhi i papaguar i çdo pacienti.

**C – Bashkëpunimet**

| Kush | Çfarë bën | Kur |
|---|---|---|
| Moduli Terminet | E njofton Faturimin që një termin u krye. | Pas `shenoSiTeKryer`. |
| Moduli Terminet | Jep të dhënat e terminit përmes `merrTermin`. | Gjatë krijimit të faturës. |
| `presentation/faturimi` | I thërret shërbimet e modulit. | Kur recepsionisti shton zë, regjistron pagesë ose anulon faturë. |
| `data/faturimi` | I ruan dhe i lexon faturat, zërat, pagesat dhe shërbimet. | Në çdo operacion. |

**R – Përgjegjësitë**

- Të dhënat: katalogu i shërbimeve, faturat, zërat e faturave, pagesat.
- Sjellja: e krijon faturën për terminin e kryer, e llogarit totalin sipas llojit të çmimit, e mban statusin në përputhje me pagesat, e llogarit rimbursimin.

**I – Ndërfaqja**

Shërbimet e ofruara:

| Shërbimi | Para-kushti | Pas-kushti |
|---|---|---|
| `krijoFaturePerTermin(terminId)` | Termini është `i kryer` dhe nuk ka faturë. | Ekziston një faturë `e hapur` për terminin, me një zë për shërbimin bazë të specializimit të mjekut. Lloji i çmimit është `me sigurim` nëse pacienti ka sigurim, përndryshe `standard`. |
| `shtoZe(faturaId, sherbimId, sasia)` | Fatura është `e hapur`. Shërbimi ekziston. Sasia është më e madhe se 0. | Fatura ka një zë më shumë. Totali është llogaritur sërish. |
| `hiqZe(faturaId, zeId)` | Fatura është `e hapur` dhe ka më shumë se një zë. | Zëri nuk është më në faturë. Totali është llogaritur sërish. |
| `ndryshoLlojinECmimit(faturaId, lloji)` | Fatura është `e hapur`. Lloji është një nga llojet e njohura. | Fatura ka llojin e ri. Totali është llogaritur sërish me strategjinë përkatëse. |
| `regjistroPagese(faturaId, shuma, menyra)` | Fatura është `e hapur` ose `pjesërisht e paguar`. Shuma është më e madhe se 0 dhe nuk e kalon mbetjen. | Ekziston një pagesë e re. Statusi është `e paguar` nëse mbetja është 0, përndryshe `pjesërisht e paguar`. |
| `anuloFature(faturaId)` | Fatura është `e hapur` ose `pjesërisht e paguar`. | Statusi është `e anuluar`. Kthehet shuma për rimbursim, e barabartë me pagesat e bëra. |
| `merrFaturen(faturaId)` | Fatura ekziston. | Kthehet fatura me zërat dhe pagesat. Gjendja nuk ndryshon. |
| `borxhiIPacientit(pacientId)` | Pacienti ekziston. | Kthehet shuma e mbetjeve të faturave të papaguara të pacientit. Gjendja nuk ndryshon. |

Shërbimet e kërkuara:

| Shërbimi | Nga kush |
|---|---|
| `regjistroVezhgues(vezhguesi)` | Moduli Terminet |
| `merrTermin(terminId)` | Moduli Terminet |
| Ruajtja dhe leximi i faturave, zërave, pagesave dhe shërbimeve | `data/faturimi` |

**P – Vetitë**

- Saktësia: totali llogaritet vetëm në një vend dhe ruhet bashkë me zërat në të njëjtin transaksion.
- Modifikueshmëria: çdo lloj çmimi është një strategji më vete. Lloji i ri shtohet me një klasë të re.
- Besueshmëria: pagesa dhe ndryshimi i statusit ruhen bashkë ose nuk ruhen fare.

**T – Kalimet mes gjendjeve**

```mermaid
stateDiagram-v2
    [*] --> eHapur : krijoFaturePerTermin
    eHapur --> pjeserishtEPaguar : pagesë e pjesshme
    eHapur --> ePaguar : pagesë e plotë
    pjeserishtEPaguar --> ePaguar : pagesë e plotë
    eHapur --> eAnuluar : anuloFature
    pjeserishtEPaguar --> eAnuluar : anuloFature
    ePaguar --> [*]
    eAnuluar --> [*]
```

"Pagesë e pjesshme" është `regjistroPagese` pas së cilës mbetja është më e madhe se 0. "Pagesë e plotë" është `regjistroPagese` pas së cilës mbetja është 0. Dy kalime e lënë faturën në të njëjtën gjendje dhe nuk janë vizatuar: `shtoZe`, `hiqZe` dhe `ndryshoLlojinECmimit` e lënë faturën `e hapur`, kurse një pagesë e pjesshme tjetër e lë `pjesërisht e paguar`.

**R – Marrëdhëniet**

- Përdor modulin Terminet (`merrTermin`, `regjistroVezhgues`), `data/faturimi` dhe `business/perbashket`.
- Përdoret nga `presentation/faturimi`.
- E zbaton ndërfaqen `VezhguesTermini` të modulit Terminet.

## 5. Atributet e cilësisë

### 5.1 Pema e dobisë

Vlerësimi është (rëndësia, vështirësia), me H = e lartë, M = e mesme, L = e ulët.

```mermaid
flowchart LR
    U["Dobia"]
    U --> B["Besueshmëria"]
    U --> Pf["Performanca"]
    U --> S["Saktësia"]
    U --> M["Modifikueshmëria"]
    B --> S1["S1: Dy recepsionistë e zënë të njëjtin orar në të njëjtën kohë. Regjistrohet vetëm një termin. (H, H)"]
    Pf --> S2["S2: Oraret e lira të një mjeku për një datë kthehen brenda 1 s me 10 000 termine. (M, M)"]
    S --> S3["S3: Pas çdo ndryshimi të zërave, totali është i barabartë me shumën e tyre në 100% të rasteve. (H, M)"]
    M --> S4["S4: Një lloj i ri çmimi shtohet me një klasë të re, pa ndryshuar klasat ekzistuese. (M, L)"]
```

| Skenari | Atributi | Moduli | Anëtari | Rëndësia | Vështirësia |
|---|---|---|---|---|---|
| S1 | Besueshmëria | Terminet | anëtari 1 | H | H |
| S2 | Performanca | Terminet | anëtari 1 | M | M |
| S3 | Saktësia | Faturimi | anëtari 2 | H | M |
| S4 | Modifikueshmëria | Faturimi | anëtari 2 | M | L |

### 5.2 Skenari S1 në detaje

| Pjesa | Përshkrimi |
|---|---|
| Burimi | Dy recepsionistë në dy kompjuterë të ndryshëm. |
| Stimuli | Të dy e dërgojnë `caktoTermin` për të njëjtin mjek, datë dhe orë, me më pak se 1 sekondë diferencë. |
| Artefakti | Moduli Terminet dhe tabela e termineve. |
| Mjedisi | Punë normale, të dy e shohin orarin si të lirë. |
| Përgjigja | Kërkesa e parë krijon terminin. E dyta refuzohet me mesazhin "Orari sapo u zu". |
| Masa | Në 100% të rasteve ekziston saktësisht një termin aktiv për atë orar. |

**Si e përmbush arkitektura.** Kontrolli i mbivendosjes dhe ruajtja bëhen brenda një transaksioni në `business/terminet`. Para kontrollit, `data/terminet` e bllokon rreshtin e mjekut (`SELECT ... FOR UPDATE`), kështu që kërkesa e dytë pret derisa e para të përfundojë dhe pastaj e gjen orarin të zënë. Meqë rregulli është vetëm në shtresën e biznesit, nuk ka rrugë tjetër për të krijuar termin pa kaluar nëpër të.

## 6. Hartimi ndërmjet modeleve

### 6.1 Nga modeli konceptual te modulet

| Koncepti | Njësia që e zotëron |
|---|---|
| Person, Pacient | Pjesa e përbashkët |
| Mjek, Specializim, OrarPune, Termin | Moduli Terminet |
| Sherbim, Fature, ZeFature, Pagese | Moduli Faturimi |

Asociacioni `Termin – Fature` i modelit konceptual realizohet me dy shërbimet që i lidhin modulet: `regjistroVezhgues` dhe `merrTermin`.

Statuset `Termin.statusi` dhe `Fature.statusi` të modelit konceptual janë gjendjet S dhe kalimet T të moduleve përkatëse.

Shërbimi bazë i një specializimi është vendim dizajni dhe nuk është pjesë e modelit konceptual: në katalog, çdo specializim ka saktësisht një shërbim të shënuar si bazë (kontrolli).

### 6.2 Nga modulet te shtresat

| Moduli | Prezantimi | Biznesi | Të dhënat |
|---|---|---|---|
| Terminet | `presentation/terminet` | `business/terminet` | `data/terminet` |
| Faturimi | `presentation/faturimi` | `business/faturimi` | `data/faturimi` |

### 6.3 Nga kërkesat te modelet

| Kërkesa | Moduli | Ku shihet në modele |
|---|---|---|
| KF1–KF4 | Terminet | Ndërfaqja 4.2 (I), diagrami i gjendjeve 4.2 (T) |
| KF5 | Faturimi dhe Terminet | Diagrami i sekuencës 3.2 |
| KF6–KF10 | Faturimi | Ndërfaqja 4.3 (I), diagrami i gjendjeve 4.3 (T) |
| KJF1, KJF2 | Terminet | Skenarët S1 dhe S2 |
| KJF3, KJF4 | Faturimi | Skenarët S3 dhe S4 |

Modeli statik (3.1) dhe modeli dinamik (3.2) e përshkruajnë të njëjtin sistem: çdo pjesëmarrës i diagramit të sekuencës është një paketë e diagramit të paketave, dhe çdo mesazh ndjek një shigjetë varësie të tij. Përjashtim është njoftimi `terminiNdryshoi`, që shkon nga Terminet te Faturimi përmes ndërfaqes `VezhguesTermini`. Ndërfaqja i takon modulit Terminet, prandaj varësia në kod mbetet nga Faturimi te Terminet.

## 7. Arsyetimi

### 7.1 Problemi

Duhet një sistem ku dy studentë punojnë paralelisht në dy module që bashkëpunojnë, pa u bërë njëri i varur nga detajet e tjetrit, dhe ku rregullat e klinikës nuk mund të anashkalohen.

### 7.2 Kufizimet

- Stili duhet të jetë një nga katër stilet e pranuara: shtresor, pipe-and-filter, shared-data, event-driven.
- Numri i moduleve është i barabartë me numrin e anëtarëve, pra dy.
- Ekipi njeh PHP dhe MySQL.
- Kodi duhet të jetë i orientuar nga objektet dhe të ketë së paku dy modele projektimi.

### 7.3 Alternativat

| Alternativa | Përparësia | Pse nuk u zgjodh |
|---|---|---|
| Event-driven | Modulet do të ishin plotësisht të ndara. | Faturimi ka nevojë edhe për pyetje të drejtpërdrejta (`merrTermin`). Një mekanizëm i plotë ngjarjesh është i tepërt për dy module në një server. |
| Shared-data | Të dy modulet do të lexonin nga e njëjta bazë. | Faturimi do ta lexonte tabelën e termineve drejtpërdrejt dhe rregullat e Termineve do të mund të anashkaloheshin. |
| Pipe-and-filter | I thjeshtë për përpunim hap pas hapi. | Sistemi është ndërveprues, nuk është rrjedhë përpunimi të dhënash. |
| Framework me strukturë të gatshme (Laravel) | Zhvillim më i shpejtë. | E imponon strukturën e vet dhe e lejon prezantimin ta prekë bazën drejtpërdrejt, çka e shkel rregullin e shtresave. |

### 7.4 Dizajni përfundimtar

U zgjodh stili shtresor me tri shtresa, i zbatuar në PHP 8 pa framework, me MySQL dhe PDO.

- Modulet janë prerje vertikale nëpër shtresa, siç e kërkon stili për projektin.
- Lidhja mes moduleve është vetëm në shtresën e biznesit dhe vetëm në një drejtim: Faturimi varet nga Terminet.
- Njoftimi për terminin e kryer bëhet me modelin e projektimit **Observer**. Kjo e mban modulin Terminet të pavarur nga Faturimi dhe lejon që më vonë të shtohen dëgjues të tjerë, p.sh. njoftimet me email.
- Llogaritja e çmimit bëhet me modelin e projektimit **Strategy**, që e përmbush skenarin S4.
- Shtresa e të dhënave kthen rreshta të thjeshtë, që të mos varet nga klasat e biznesit.

Çmimi i këtij dizajni është pak më shumë kod për kalimin e të dhënave mes shtresave. E pranojmë sepse rregullat mbeten në një vend dhe secili anëtar e ka pjesën e vet të qartë.
