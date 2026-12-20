# Modeli konceptual

**Projekti:** Sistemi për menaxhimin e termineve dhe faturimit në klinikë private
**Lënda:** Dizajni i Sistemit të Softuerit, UBT, 2026

## 1. Qëllimi i modelit

Ky model tregon konceptet e fushës së problemit me të cilat punon sistemi: njerëzit, terminet, shërbimet, faturat dhe pagesat. Nuk përshkruan klasat e kodit. Klasat e programuara përshkruhen më vonë në dokumentin e dizajnit të detajuar (DDD).

Klinika është poliklinikë private me disa mjekë të specializimeve të ndryshme. Pacientët vijnë me termin dhe paguajnë për shërbimet e kryera.

## 2. Diagrami i klasave

```mermaid
classDiagram
    direction TB

    class Person {
        <<abstract>>
        emri
        mbiemri
        telefoni
        email
    }
    class Pacient {
        numriPersonal
        dataLindjes
        kaSigurim
    }
    class Mjek {
        numriLicences
        dataPunesimit
    }
    class Specializim {
        emri
        pershkrimi
    }
    class OrarPune {
        dita
        oraFillimit
        oraMbarimit
    }
    class Termin {
        data
        oraFillimit
        kohezgjatja
        arsyeja
        statusi
    }
    class Sherbim {
        emri
        cmimiBaze
        kohezgjatja
    }
    class Fature {
        numri
        dataLeshimit
        llojiCmimit
        totali
        statusi
    }
    class ZeFature {
        sasia
        cmimiNjesi
        zbritja
    }
    class Pagese {
        data
        shuma
        menyra
    }

    Person <|-- Pacient
    Person <|-- Mjek

    Pacient "1" --> "0..*" Termin : cakton
    Mjek "1" --> "0..*" Termin : pranon

    Termin "1" --> "0..1" Fature : faturohet me
    Fature "1" o-- "1..*" ZeFature : permban
    Fature "1" --> "0..*" Pagese : paguhet me
    ZeFature "0..*" --> "1" Sherbim : per

    Mjek "1" --> "1..*" OrarPune : punon sipas
    Mjek "0..*" --> "1" Specializim : ka
    Specializim "1" --> "0..*" Sherbim : ofron
```

## 3. Përshkrimi i klasave

| Klasa | Çfarë paraqet | Atributet | Moduli |
|---|---|---|---|
| Person | Çdo njeri që sistemi e njeh. Klasë e përgjithshme, nuk ekziston vetë. | emri, mbiemri, telefoni, email | e përbashkët |
| Pacient | Personi që merr shërbime në klinikë. | numriPersonal, dataLindjes, kaSigurim | e përbashkët |
| Mjek | Personi që i kryen shërbimet. | numriLicences, dataPunesimit | Terminet |
| Specializim | Fusha mjekësore e mjekut, p.sh. kardiologji ose dermatologji. | emri, pershkrimi | Terminet |
| OrarPune | Një interval kohor në javë kur mjeku pranon pacientë. | dita, oraFillimit, oraMbarimit | Terminet |
| Termin | Takimi i caktuar mes një pacienti dhe një mjeku. | data, oraFillimit, kohezgjatja, arsyeja, statusi | Terminet |
| Sherbim | Një shërbim mjekësor me çmim, p.sh. kontroll, EKG ose ultrazë. | emri, cmimiBaze, kohezgjatja | Faturimi |
| Fature | Dokumenti që tregon sa i detyrohet pacienti klinikës për një termin. | numri, dataLeshimit, llojiCmimit, totali, statusi | Faturimi |
| ZeFature | Një rresht i faturës: një shërbim, sasia dhe çmimi i tij. | sasia, cmimiNjesi, zbritja | Faturimi |
| Pagese | Një shumë që pacienti e ka paguar për një faturë. | data, shuma, menyra | Faturimi |

**Vlerat e atributeve me gjendje:**

- `Termin.statusi`: i caktuar, i konfirmuar, i kryer, i anuluar, i munguar.
- `Fature.statusi`: e hapur, pjesërisht e paguar, e paguar, e anuluar.
- `Fature.llojiCmimit`: standard, me sigurim shëndetësor, me zbritje.
- `Pagese.menyra`: para në dorë, kartelë, transfer bankar.

## 4. Asociacionet dhe multipliciteti

| Asociacioni | Multipliciteti | Shpjegimi |
|---|---|---|
| Mjek – Specializim | 0..* : 1 | Çdo mjek ka saktësisht një specializim. Një specializim mund të ketë disa mjekë ose asnjë. |
| Mjek – OrarPune | 1 : 1..* | Mjeku ka të paktën një interval pune. Çdo interval i takon një mjeku. |
| Specializim – Sherbim | 1 : 0..* | Çdo shërbim ofrohet brenda një specializimi. |
| Pacient – Termin | 1 : 0..* | Pacienti mund të ketë shumë termine. Çdo termin është për një pacient. |
| Mjek – Termin | 1 : 0..* | Mjeku pranon shumë termine. Çdo termin është te një mjek. |
| Termin – Fature | 1 : 0..1 | Termini ka faturë vetëm pasi të jetë kryer. Çdo faturë lidhet me një termin. |
| Fature – ZeFature | 1 : 1..* | Fatura ka të paktën një zë. |
| ZeFature – Sherbim | 0..* : 1 | Çdo zë i referohet një shërbimi. I njëjti shërbim paraqitet në shumë fatura. |
| Fature – Pagese | 1 : 0..* | Fatura mund të paguhet me disa pagesa (me këste) ose të mos jetë paguar ende. |

## 5. Trashëgimia dhe agregimi

**Trashëgimia (lloj-i):** `Pacient` dhe `Mjek` janë lloje të `Person`. Të dy kanë emër, mbiemër, telefon dhe email, por secili ka edhe të dhënat e veta: pacienti numrin personal dhe sigurimin, mjeku numrin e licencës.

**Agregimi (pjesë-tërësi):** `Fature` përbëhet nga `ZeFature`. Fatura është tërësia, zërat janë pjesët e saj. Totali i faturës është shuma e zërave.

## 6. Konceptet sipas moduleve

| Moduli | Anëtari | Konceptet |
|---|---|---|
| Terminet | _emri i anëtarit 1_ | Mjek, Specializim, OrarPune, Termin |
| Faturimi | _emri i anëtarit 2_ | Sherbim, Fature, ZeFature, Pagese |
| E përbashkët | i gjithë grupi | Person, Pacient |

**Lidhja mes moduleve** është asociacioni `Termin – Fature`. Kur termini kalon në statusin "i kryer", moduli i Faturimit krijon faturën për të. Faturimi i merr të dhënat e terminit (pacientin dhe mjekun) nga moduli i Termineve.

## 7. Rregullat e fushës së problemit

1. Një mjek nuk mund të ketë dy termine që mbivendosen në kohë.
2. Termini caktohet vetëm brenda orarit të punës së mjekut.
3. Fatura krijohet vetëm për termin me statusin "i kryer".
4. Totali i faturës është gjithmonë i barabartë me shumën e zërave të saj, pas zbritjeve.
5. Shuma e pagesave të një fature nuk e kalon totalin e saj.
6. Fatura kalon në "e paguar" kur shuma e pagesave e arrin totalin.
