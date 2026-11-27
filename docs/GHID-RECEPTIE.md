# Ghid pentru personalul de la recepție

Pentru cine: recepționeri, asistenți și manageri de locație care lucrează zilnic în CRM-ul **Optica Optofarm**.
Ce găsiți aici: pașii exacți pentru programări, pacienți, solicitări, comenzi de ochelari și încasări, cu denumirile butoanelor așa cum apar pe ecran.

> **Meniul diferă de la o persoană la alta.** Vedeți doar ce permite rolul dumneavoastră și doar locațiile care v-au fost atribuite. Dacă lipsește un meniu sau o locație de care aveți nevoie, nu este o defecțiune: cereți administratorului să vă schimbe rolul sau locațiile.

---

## 1. Începutul zilei

### Autentificarea
1. Deschideți adresa CRM-ului, de forma `https://site/crm/login`.
2. Introduceți emailul și parola. Primiți parola inițială printr-un email de invitație (butonul **Setează parola**, valabil 72 de ore). Dacă expiră, apăsați **Ați uitat parola?** pe pagina de autentificare.
3. Dacă rolul dumneavoastră cere verificare în doi pași (2FA), la prima autentificare scanați codul QR cu o aplicație de autentificare (de exemplu Google Authenticator) și introduceți codul din 6 cifre. Rolurile de recepție nu o cer în mod obișnuit; o cer rolurile de conducere și financiar.
4. Limba (**RO** / **HU**) se schimbă din colțul din dreapta sus, oricând.

### Ecranul „Astăzi”
Prima pagină arată **programările de azi** din locațiile dumneavoastră. Din ea ajungeți rapid în calendar sau în dosarul pacientului.

### Meniul dumneavoastră (tipic pentru recepție)
| Meniu | La ce folosește |
|---|---|
| **Astăzi** | programările de azi |
| **Calendar** | programări pe locație și medic: creare, mutare, anulare, statusuri, listă de așteptare |
| **Pacienți** | căutare, pacient nou, dosar |
| **Solicitări** | mesajele și cererile primite de pe site |
| **Sarcini** | lucruri de făcut (apeluri, retrimiteri etc.) |
| **Comenzi ochelari** | comenzi de la preluare până la predare |
| **Încasări** | plăți și restituiri |
| **Orare de lucru** | doar vizualizare: când lucrează fiecare medic |
| **Jurnal mesaje** | ce mesaje au plecat către pacienți și cu ce rezultat |

### Reguli de bază
- Lucrați doar cu **datele de care aveți nevoie**. Fiecare deschidere a unui dosar, afișarea CNP-ului și descărcarea unui document se **jurnalizează** (cine, când).
- **Nu scrieți date medicale** în câmpurile de note, în solicitări sau în sarcini. Notele sunt administrative. Datele medicale se trec numai în fișa medicală, de către personalul medical.
- Nu împărțiți parola și deconectați-vă (**Ieșire**, jos în meniul din stânga) când părăsiți postul.
- Dacă folosiți un calculator comun, nu salvați parola în browser.

---

## 2. Calendarul

### Alegerea a ceea ce vedeți
Sus aveți filtrele:
- **Locație**: apar doar locațiile dumneavoastră. Dacă nu aveți niciuna, calendarul vă spune să cereți administratorului să vă atribuie una.
- **Specialist**: *Toți specialiștii* sau unul anume. **Vizualizarea pe săptămână cere alegerea unui specialist.**
- **Status**: *Programări active* (implicit), *Anulate și neprezentări* sau *Toate*.

Vizualizări: **Zi**, **Săptămână**, **Lună**, **Agendă**. Butonul **Azi** revine la ziua curentă; săgețile și câmpul de dată schimbă ziua.

Calendarul se **reîmprospătează singur** (la câteva secunde); lângă dată apare „Actualizat la …”. Dacă pierdeți conexiunea, vedeți „Fără conexiune” și calendarul se actualizează când revine.

Coloanele sunt medicii care lucrează în ziua respectivă. Zona gri înseamnă că medicul nu lucrează în acel interval.

### Statusurile unei programări
| Status | Înseamnă |
|---|---|
| **În așteptare** | cerere (de obicei de pe site) care **încă trebuie confirmată** de recepție |
| **Confirmată** | programare stabilită |
| **Sosit** | pacientul a ajuns în clinică |
| **În consultație** | pacientul este la medic |
| **Finalizată** | consultația s-a încheiat |
| **Anulată** | anulată, cu motiv |
| **Neprezentat** | pacientul nu a venit |
| **Expirată** | cerere neconfirmată la timp |
| **Rezervare temporară** | tehnic: cineva completează acum formularul de pe site pentru acel interval (se eliberează singură după câteva minute) |

Trecerile permise între statusuri sunt limitate (nu puteți, de exemplu, finaliza o programare care nu a avut loc). Butoanele din detaliile programării arată doar ce se poate face în acel moment.

### Programare nouă (pas cu pas)
1. Alegeți **Locația** și, dacă vreți, medicul.
2. Faceți clic pe un **interval liber** din coloana medicului. Se deschide panoul **Programare nouă** în dreapta.
3. Verificați **Specialist**, **Serviciu**, **Data** și **Ora**. Lista de servicii conține doar ce oferă medicul în locația respectivă.
   - Dacă apare mesajul „Specialistul nu are servicii setate în această locație”, anunțați administratorul.
4. La **Pacient**:
   - scrieți cel puțin 2 caractere din **nume, telefon sau cod** și alegeți pacientul din listă; sau
   - apăsați **Pacient nou** și completați **Nume**, **Prenume**, **Telefon**, **Email**; sau
   - bifați **Doar date de contact (fără fișă)** pentru un apel rapid: introduceți **Nume și prenume** și **Telefon**, fără a crea dosar.
5. Alegeți **Limba pentru mesaje** (RO/HU) și, dacă e cazul, o **Notă internă** (doar administrativă).
6. Apăsați **Creează programarea**.

Programările create de recepție sunt **Confirmate** imediat.

**Atenție la duplicate:** dacă există deja pacienți cu același telefon sau nume, apare „Există deja pacienți cu același telefon sau nume”. Alegeți **Folosește** pe cel corect, ca să nu creați dosare duble. Același telefon poate aparține mai multor membri ai familiei: verificați numele.

Programarea **nu se poate suprapune** cu alta și nu poate fi în afara programului medicului. Dacă sistemul refuză, alegeți alt interval. Doar o persoană cu drept de gestionare a orarelor poate permite excepții.

### Detaliile unei programări
Faceți clic pe programare. În panoul din dreapta vedeți: statusul, **Când**, **Serviciu**, **Specialist**, **Telefon**, **Pacient** (cod), **Limba pentru mesaje**, **Creată de** și **Istoric** (cine și când a schimbat ceva).

- **Schimbă statusul**: butoane precum **Confirmă**, **Marchează sosit**, **Intră în consultație**, **Finalizează**, **Neprezentat**, **Readu în așteptare**.
- **Mută**: alegeți data și ora noi, apoi **Mută programarea**. Alternativ, **trageți programarea** pe alt interval și confirmați mesajul „Mutați programarea pe … la ora …?”. Pe telefon sau de la tastatură folosiți **Mută** din detalii.
- **Anulează programarea**: alegeți **Motivul anulării** (*La cererea pacientului*, *Pacientul nu a confirmat*, *La cererea clinicii*, *Specialist indisponibil*, *Programare dublă*, *Alt motiv*), adăugați **Detalii** și apăsați **Anulează**. Anularea rămâne în istoric, cu numele dumneavoastră.
- **Pacienți în așteptare pentru acest interval**: în detaliile unei programări anulate, sistemul arată pacienții din lista de așteptare care s-ar potrivi cu intervalul eliberat. Apăsați **Programează** lângă numele lor.

### Cererile de pe site
Programările făcute de pacienți pe site apar în calendar ca **În așteptare** (dacă locația cere confirmarea recepției) sau direct **Confirmate** (dacă locația are confirmare automată).
1. Deschideți programarea **În așteptare**.
2. Contactați pacientul dacă este nevoie.
3. Apăsați **Confirmă** sau **Anulează programarea** (cu motiv).

**Cererile neconfirmate expiră automat după 24 de ore** și intervalul se eliberează. Verificați-le de câteva ori pe zi.

### Lista de așteptare
Butonul **Listă de așteptare (n)** arată pacienții care vor un interval mai devreme.
- **Adaugă în listă**: pacientul, perioada (**Disponibil de la … până la …**), *Orice serviciu* / *Orice specialist* sau unul anume, **Preferințe**.
- **Scoate din listă** când nu mai e nevoie.

---

## 3. Pacienți

### Căutarea
La **Pacienți**, scrieți în câmpul de căutare **nume, telefon, cod sau email**. Bifa **Doar arhivați** arată dosarele arhivate (care nu apar în căutările obișnuite).
Căutați **întotdeauna înainte să creați** un pacient nou.

### Pacient nou
1. Apăsați **Pacient nou**.
2. Completați datele administrative: **Nume**, **Prenume**, telefon, email, **Data nașterii**, **Limba preferată**, **Locația principală**, **Sursă** (*Recepție*, *Telefon* etc.).
3. Dacă sistemul afișează **„Există dosare asemănătoare”**, verificați dacă nu este aceeași persoană:
   - dacă **da**, deschideți dosarul existent;
   - dacă **nu** (de exemplu doi frați cu același telefon), apăsați **Este altă persoană – salvează**.

### Dosarul pacientului
Filele dosarului (vedeți doar cele permise rolului dumneavoastră):

| Fila | Ce conține |
|---|---|
| **Date personale** | datele administrative, familia, reprezentantul legal |
| **Programări și vizite** | programările și vizitele efectuate |
| **Comenzi** | comenzile de ochelari ale pacientului |
| **Financiar** | servicii efectuate, încasări, sold |
| **Documente** | fișiere private ale pacientului |
| **Comunicări** | mesajele trimise pacientului |
| **Consimțăminte** | acordurile pentru mesaje comerciale |
| **Sarcini** | sarcinile legate de pacient |
| **Istoric** | cronologia: programări, documente, solicitări, mesaje |

Filele **Fișe medicale** și **Prescripții** sunt vizibile doar personalului medical autorizat. Recepția **nu** le vede.

Butonul **Programează** (sus, în dosar) deschide **Calendarul**. Alegeți locația, medicul și intervalul, apoi căutați pacientul în panoul **Programare nouă** (nu se completează singur).

### Editarea datelor
- Apăsați **Editează**, schimbați și salvați („Datele pacientului au fost salvate”).
- **Note administrative**: doar informații administrative (preferințe de contact, program). **Fără date medicale.**
- **CNP**: se păstrează criptat. Dacă aveți dreptul, apăsați **Afișează**: fiecare afișare se jurnalizează. Câmpul „CNP (nou sau corectat)” se completează doar când adăugați sau corectați; lăsat gol, **nu șterge** valoarea existentă.

### Minori și familie
- Pentru un minor, completați **Reprezentant legal** (căutați părintele sau tutorele în registru). Dosarul afișează „Are reprezentant legal”.
- La **Familie**, **Adaugă o rudă (pacient existent)**, alegeți **Relația** (părinte, copil, soț/soție, frate/soră, tutore, altă relație). Relația apare în ambele dosare.

### Documente
La **Documente**: **Adaugă un document**, alegeți fișierul (**PDF, JPG, PNG sau WebP, maximum 20 MB**), **Denumire** și **Categorie** (*Investigație*, *Imagistică*, *Document extern*, *Consimțământ semnat*, *Act de identitate*, *Altele*), apoi **Încarcă**.
Fișierul este privat și se descarcă numai prin aplicație (**Descarcă**); fiecare descărcare se jurnalizează. Un fișier care nu este PDF sau imagine validă este respins.

### Consimțăminte (mesaje comerciale)
Fila **Consimțăminte** arată, pe canale (**Email**, **SMS**, **WhatsApp**), dacă pacientul a **Acordat**, **Refuzat / retras** sau nu a dat acord pentru mesaje comerciale.
- **Înregistrează acordul** doar dacă pacientul l-a dat **explicit**.
- **Înregistrează retragerea** dacă pacientul cere să nu mai primească mesaje.
- Acordul comercial **nu este o condiție** pentru programare. Mesajele despre programări și comenzi se trimit oricum.

### Duplicate și arhivare
Recepția nu unește și nu arhivează dosare. Dacă găsiți **același pacient în două dosare**, notați codurile (de exemplu din fila **Sarcini**, ca sarcină administrativă) și anunțați managerul de locație sau administratorul. Unirea păstrează programările, comenzile și documentele într-un singur dosar.

---

## 4. Solicitări (de pe site)

Mesajele din formularele site-ului ajung la **Solicitări**. Tipuri: **Mesaj general**, **Întrebare despre lentile sau rame**, **Cerere de programare**, **Colaborare B2B (fabrica de lentile)**.

Statusuri: **Nouă** → **Contactat** → **În lucru** → **Convertită** (legată de un pacient) sau **Închisă**.

### Cum lucrați o solicitare
1. Filtrați **Active (nouă, contactat, în lucru)**; bifa **Doar ale mele** arată doar ce vă este atribuit.
2. Deschideți solicitarea: vedeți persoana, **Primită**, **Limba**, **Pagina sursă**, **Mesajul**.
3. Stabiliți **Responsabilul** și **Termenul** și salvați.
4. Contactați persoana. Adăugați o **Notă internă** (fără date medicale) și schimbați statusul.
5. Dacă persoana devine pacient: **Caută în registru** → **Leagă**. Dacă nu există, **Creează pacient nou din solicitare**, după ce confirmați că persoana nu este deja în registru („Ați verificat că persoana nu există deja în registru?”).
6. Închideți solicitarea când s-a rezolvat.

Răspundeți cât mai repede, mai ales la **Cerere de programare**.

---

## 5. Sarcini

**Sarcini** este lista de lucruri de făcut a echipei.
- Alegeți **Ale mele** sau **Locațiile mele**, și filtrul **De făcut** / **Finalizate** / **Toate**.
- **Sarcină nouă**: **Ce trebuie făcut**, **Detalii**, **Termen**, **Responsabil**, bifa **Urgent**. Doar informații administrative.
- **Marchează ca finalizată** când e gata; **Redeschide** dacă ați greșit; **Anulează** dacă nu mai e nevoie.
- Sarcinile pot fi legate de o solicitare, un pacient sau o programare.

---

## 6. Comenzi de ochelari

### Comandă nouă
1. **Comenzi ochelari** → **Comandă nouă**.
2. **Caută pacientul** și alegeți-l.
3. Stabiliți **Responsabilul** și **Termenul estimat**.
4. Dacă există, legați **Prescripția** și **Consultația**. Valorile prescripției le văd doar cei autorizați.
5. La **Articole**, **Adaugă un articol**: **Tip** (*Ramă*, *Lentile*, *Tratament*, *Lentile de contact*, *Serviciu*, *Altele*), **Descriere**, **Cant.**, **Preț unitar (lei)**. Vedeți **Total**, **Încasat** și **Sold**.
6. **Observații administrative**: fără date medicale.
7. **Salvează comanda**.

Nu puteți salva o comandă fără cel puțin un articol, iar **totalul nu poate fi mai mic decât suma deja încasată** (faceți întâi o restituire, dacă e cazul).

### Statusurile comenzii
**Comandă nouă** → **La laborator** / **În lucru** → **Control calitate** → **Gata de ridicare** → **Predată**. **Anulat** se poate alege din orice status, cu o **Notă obligatorie**.
- Folosiți **Schimbă statusul** și, la nevoie, o notă. Sistemul permite doar trecerile logice.
- Comenzile cu termen depășit sunt marcate **Întârziată**; filtrați **Doar întârziate** și **Deschise**.
- Când comanda devine **Gata de ridicare**, pacientul primește un mesaj **doar dacă** regula „Comandă gata de ridicare” este activă și canalul este configurat (decide administratorul).

### Predarea
1. Verificați **Sold**.
2. Dacă soldul nu este zero, **încasați diferența** (vezi secțiunea 7) sau bifați **Predau cu sold restant (se notează în istoric)**.
3. Treceți comanda la **Predată**.
4. Tipăriți **Document de predare** și cereți **semnătura** pacientului.

O comandă **Predată** sau **Anulată** nu se mai modifică. Dacă între timp cineva a modificat comanda, vedeți mesajul „Comanda a fost modificată între timp de altcineva. Reîncărcați pagina.”

---

## 7. Încasări

Pagina **Încasări** arată situația pe perioadă (**De la / Până la**): **Total pe metode**, **Încasat net**, valoarea serviciilor și a comenzilor predate. Încasările se înregistrează din **dosarul pacientului** (fila **Financiar**) sau din **comandă**.

### Încasare
1. Apăsați **Încasează**.
2. **Suma (lei)**: scrieți ca `123,45`.
3. **Metoda**: *Numerar*, *Card*, *Transfer bancar*, *Voucher*, *Altă metodă*.
4. **Referință (nr. bon, tranzacție)** și **Notă**, dacă e cazul.
5. Salvați. O încasare înainte de predare apare ca **avans**.

Suma nu poate depăși soldul: „Suma depășește soldul de …”.

### Servicii efectuate
În fila **Financiar**, **Adaugă serviciu efectuat** (**Serviciul**, **Programarea**, **Data**) pentru ca valoarea serviciului să apară în sold.

### Corecturi
- **Ați greșit suma sau metoda?** Recepția **nu poate anula** o încasare și nici nu poate face **restituiri**: ambele cer dreptul de restituire, pe care îl au managerul de locație și financiarul. Anunțați-l pe unul dintre ei, cu numărul comenzii și suma.
- Când o încasare se anulează (**Anulează înregistrarea**, cu **motiv**), înregistrarea **rămâne în jurnal**, marcată „Anulată”; nu se șterge nimic.
- Dacă un serviciu efectuat are încasări, acestea se restituie înainte ca serviciul să poată fi anulat.

> **Important:** documentele din CRM **nu sunt documente fiscale**. Bonul fiscal sau factura se emit separat, din sistemul fiscal al firmei.

---

## 8. Mesaje către pacienți

**Jurnal mesaje** arată fiecare mesaj trimis: destinatar, canal (**Email**, **SMS**, **WhatsApp**), tip (confirmare, reminder, comandă gata etc.) și status:

| Status | Ce să faceți |
|---|---|
| **Livrat** | nimic: furnizorul a confirmat livrarea |
| **Acceptat de furnizor** / **Trimis** | mesajul a plecat; nu înseamnă neapărat că a ajuns |
| **Eșuat** | puteți apăsa **Retrimite** după ce verificați numărul sau emailul pacientului |
| **Rezultat neconfirmat** | **nu retrimiteți imediat**: verificați la pacient sau la furnizor, ca să nu primească mesajul de două ori |
| **Netrimis** | motivul apare lângă status (de exemplu „pacientul nu are contact pentru SMS”, „pacientul nu mai are acord”, „canalul nu este configurat”) |

Alte lucruri utile:
- **Anulează trimiterea** oprește un mesaj aflat în așteptare.
- Mesajele comerciale se trimit **doar** pacienților cu acord. Mesajele operaționale (confirmări, remindere) nu cer acord.
- Mesajele **nu pleacă** dacă un administrator nu a configurat canalul și nu a activat regula respectivă. Dacă pacienții nu primesc remindere, anunțați administratorul.
- **Rechemare la control**: în dosar, fila **Comunicări**, **Programează o rechemare**: alegeți locația și **Data mesajului** (o zi viitoare). Mesajul invită pacientul să facă o programare, fără detalii medicale. Funcționează doar dacă regula „Rechemare la control” este activă.
- Pe un **site de test** niciun mesaj nu ajunge la pacienți reali.

---

## 9. Situații frecvente

| Situație | Ce faceți |
|---|---|
| Nu găsesc pacientul | căutați după telefon sau cod, apoi după nume parțial; verificați **Doar arhivați**; dacă tot nu există, creați dosarul |
| Doi pacienți cu același telefon | normal (familie): alegeți după nume; verificați data nașterii |
| Pacientul vrea altă oră | **Mută** (sau trageți programarea); dacă nu găsiți loc, adăugați-l în **Listă de așteptare** |
| Medicul a plecat în concediu | administratorul înregistrează concediul; programările afectate apar într-o listă și **nu se mută automat**: contactați pacienții și mutați/anulați din calendar |
| Pacientul nu a venit | **Neprezentat** (se poate reveni la **Confirmată** dacă a fost o greșeală) |
| Am anulat din greșeală | o programare **Anulată** nu se redeschide: creați una nouă |
| Mesajul „Comanda a fost modificată între timp” | reîncărcați pagina și refaceți modificarea |
| Mesaj „Nu aveți acces la nicio locație” | cereți administratorului să vă atribuie locația |
| Mi-am uitat parola | **Ați uitat parola?** pe pagina de autentificare |
| Am pierdut telefonul cu codurile 2FA | administratorul vă poate reseta 2FA |
| Pacientul cere să-i ștergem datele sau să afle ce date avem | nu decideți singur: transmiteți cererea scrisă conducerii/administratorului |
| Pagina arată ciudat sau dă eroare | reîncărcați (F5); dacă persistă, notați ce făceați și ora și anunțați administratorul |

---

## 10. Fișă rapidă

**Programare nouă:** Calendar → clic pe interval liber → pacient (căutați întâi!) → serviciu → **Creează programarea**.
**Sosit:** clic pe programare → **Marchează sosit**.
**Mutare:** trageți programarea sau **Mută**. **Anulare:** **Anulează programarea** + motiv.
**Cerere de pe site:** programare **În așteptare** → **Confirmă** în 24 de ore.
**Pacient nou:** căutați → **Pacient nou** → verificați duplicatele.
**Comandă:** Comenzi ochelari → **Comandă nouă** → articole → statusuri → **Predată** (încasați soldul).
**Încasare:** **Încasează** → sumă, metodă → salvați. Nu este bon fiscal.
**Regula de aur:** fără date medicale în note, fără parole împărțite, **Ieșire** la plecare.
