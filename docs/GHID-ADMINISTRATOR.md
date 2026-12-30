# Ghid pentru administratorul platformei

Pentru cine: superadministratorul și administratorul operațional al platformei **Optica Optofarm** (site, CRM, programări, mesaje).
Denumirile din **bold** sunt cele de pe ecran. Pentru instalarea tehnică pe hosting (cPanel, cron, document root) vezi `DEPLOYMENT.md`; matricea completă a permisiunilor este în `PERMISSIONS.md`.

---

## 1. Ce administrați

Platforma are trei părți legate între ele:

| Parte | Ce conține | Cine o folosește |
|---|---|---|
| **Site public** (RO/HU) | pagini, servicii, medici, puncte de lucru, oferte, programare online, formulare de contact | pacienții |
| **CRM** | calendar și tipărirea programului, pacienți, solicitări, mesaje, rapoarte | personalul clinicii |
| **Administrare și sistem** | locații, medici, servicii, orare, utilizatori, roluri, CMS, traduceri, canale de mesaje, backup, actualizări, import | dumneavoastră |

Principii pe care platforma le aplică și pe care trebuie să le păstrați:
1. **Refuz implicit**: o acțiune este permisă doar dacă rolul o conține explicit. Verificarea se face **pe server**, nu doar prin ascunderea butoanelor.
2. **Domeniu pe locații**: personalul vede doar locațiile atribuite. Doar conducerea și administratorii au **Toate locațiile**.
3. **Datele clinice sunt separate**: nici superadministratorul nu primește automat acces la fișe medicale și prescripții; și-l poate acorda explicit, iar acordarea se jurnalizează.
4. **Nu se transmit date clinice către servicii AI** și nimic nu se traduce automat din observațiile medicale ale personalului.
5. **Jurnalizare**: autentificările, accesările de dosare, exporturile, descărcările de documente, schimbările de drepturi se înregistrează (cine, când, de la ce adresă). Jurnalul nu conține parole sau texte clinice.

---

## 2. Primii pași după instalare

### Autentificarea și 2FA
1. Intrați la `https://domeniu/crm/login` cu contul creat în installer.
2. **În acest moment, verificarea în doi pași (2FA) nu este obligatorie** (`TWO_FACTOR_ENFORCED=false` în `.env`): vă autentificați doar cu email și parolă, iar **Sistem → Diagnostic** afișează un avertisment. **Înainte de a lucra cu datele reale ale pacienților, activați-o**: adăugați în `.env` linia `TWO_FACTOR_ENFORCED=true`. De atunci 2FA este obligatorie pentru rolurile *Superadministrator*, *Administrator operațional* și *Manager locație*: la prima autentificare scanați codul QR cu o aplicație de autentificare (de exemplu Google Authenticator) și introduceți codul din 6 cifre. Cine și-a configurat deja 2FA continuă să primească cererea de cod și cât timp opțiunea este dezactivată. Dacă se pierde telefonul, aveți nevoie de un alt superadministrator care să vă reseteze 2FA.
3. După 5 încercări greșite de autentificare, contul este blocat temporar (5 minute).
4. Pentru un angajat care și-a pierdut telefonul: **Administrare → Utilizatori → utilizatorul → Resetează 2FA** (se închid și sesiunile).

### Ce păstrați în siguranță
- **Tokenul de recuperare** afișat o singură dată la finalul instalării (pentru `/recovery.php`). Se poate genera altul din **Sistem → Actualizări**.
- **`APP_KEY`** din `.env`: criptează fișele medicale, prescripțiile, CNP-urile și backup-urile. **Fără ea, datele clinice din backup nu pot fi citite.** Păstrați-o într-un manager de parole, separat de backup; nu o trimiteți prin email și nu o schimbați pe un sistem cu date.
- **Cheia secretă de semnare a actualizărilor** rămâne la furnizor, nu pe server.

### Lista de configurare inițială (în ordinea recomandată)
1. **Locații**: cele 8 puncte de lucru, cu adresă, telefon, program magazin.
2. **Servicii**: lista serviciilor și duratele implicite.
3. **Cabinete și aparatură** (resurse), dacă un serviciu cere aparat unic (OCT, câmp vizual etc.).
4. **Medici și optometriști**: profilul, locațiile unde lucrează, **Servicii și durate**.
5. **Orare de lucru** pentru fiecare medic și locație.
6. **Concedii și excepții** cunoscute (sărbători, închideri).
7. **Utilizatori** și **roluri**; legați conturile medicilor de profilurile lor.
8. **Comunicare → Canale**, apoi **Șabloane** și **Reguli de trimitere** (mesajele pornesc dezactivate).
9. **Site**: date de contact, pagini, oferte, meniuri, imagini, SEO.
10. **Traduceri**: revizuiți textele RO/HU.
11. **Sistem → Backup → Backup zilnic**, apoi **Diagnostic** (cron, backup, email).
12. Informați personalul și predați-le **Ghidul de recepție**.
13. **Înainte de datele reale:** activați 2FA (`TWO_FACTOR_ENFORCED=true`).

---

## 3. Harta meniului

Meniul din stânga se construiește după permisiunile fiecărui utilizator.

| Grup | Pagini | Permisiune necesară |
|---|---|---|
| (principal) | **Astăzi**, **Calendar**, **Pacienți**, **Solicitări**, **Rapoarte** | `appointments.view`, `patients.view`, `leads.view`, `reports.view` |
| **Planificare** | **Orare de lucru**, **Program săptămânal**, **Concedii și excepții** | `schedules.view` / `schedules.manage` |
| **Comunicare** | **Jurnal mesaje**, **Campanii**, **Șabloane mesaje**, **Reguli de trimitere**, **Canale** | `communications.view_log`, `campaigns.view`, `communications.templates`, `integrations.manage` |
| **Site** | **Pagini**, **Oferte**, **Imagini**, **Meniuri**, **Redirecționări**, **Date de contact** | `cms.edit`, `media.manage`, `cms.publish`, `seo.manage` |
| **Administrare** | **Locații**, **Medici și optometriști**, **Servicii**, **Utilizatori**, **Roluri**, **Șabloane de fișă**, **Traduceri** | `catalog.manage`, `users.view`, `roles.manage`, `medical_records.templates`, `translations.edit` |
| **Sistem** | **Diagnostic**, **Backup**, **Actualizări**, **Import date** | `system.diagnostics`, `system.backups`, `system.updates`, `system.import` |

---

## 4. Nomenclatoare: locații, servicii, medici

### Locații (**Administrare → Locații**)
**Adaugă locație**, apoi completați:
- **Informații publice**: denumirea (așa apare pe site și în mesaje), localitate, adresă, descriere.
- **Contact și hartă**: telefon, email, latitudine/longitudine (copiate din Google Maps).
- **Programul magazinului**: programul afișat pe site. **Nu** este orarul consultațiilor (acela se stabilește în Orare de lucru).
- **Setări**:
  - **Activă**: o locație inactivă nu mai primește programări.
  - **Pe site**: apare pe site după publicare.
  - **Programare online**: permite programări de pe site.
  - **Pasul de programare (minute)**: distanța dintre orele de programare din calendar și de pe site. Acum este **20 de minute** în toate locațiile și **30 de minute la Piața Republicii**. Un interval din orar poate avea, dacă e nevoie, alt pas.
  - **Confirmare**: *Recepția confirmă fiecare cerere* sau *Confirmare automată*. Cu confirmare manuală, cererile online apar **În așteptare** în calendar și expiră dacă nu sunt confirmate în **24 de ore** (valoarea se poate schimba în `.env`: `BOOKING_PENDING_EXPIRY_HOURS`).
- **Șterge locația**: dispare de pe site și din programările noi; istoricul rămâne. Dacă există programări viitoare, ștergerea este blocată până le mutați sau le anulați.

Locațiile curente: Târgu Mureș (Str. Poștei 3, Piața Trandafirilor 53, Piața Republicii 5, Bd. 1 Decembrie 1918 nr. 49, Str. Gheorghe Doja 64-68, Bd. 1 Decembrie 1918 nr. 182-184 „Fortuna”), Reghin (Str. Școlii 11) și Sovata (Str. Principală 196). Telefoanele de programare afișate pe site se setează la **Site → Date de contact**.

### Servicii (**Administrare → Servicii**)
**Adaugă serviciu**: denumire, cod (opțional, util la import), categorie (*Consultație*, *Investigație*, *Optometrie*, *Tratament*, *Intervenție chirurgicală*, *Altele*), descriere publică, **pregătire** (de exemplu, venire însoțit după dilatarea pupilei), valorile implicite de programare (durată etc.) și **preț** (lăsați gol dacă nu se afișează). Bifa de publicare face serviciul vizibil pe site și în programarea online, după publicare.
Valorile implicite se pot ajusta pentru fiecare medic și locație.

### Cabinete și aparatură (resurse)
Se gestionează **în pagina fiecărei locații** (**Administrare → Locații →** locația **→ Cabinete și aparatură**). Resursele care pot fi ocupate de **o singură programare odată** (cabinet, OCT, câmp vizual, ecograf, sinoptofor, topograf cornean, altă aparatură). Un serviciu care cere aparatul OCT nu se poate programa în paralel la doi medici dacă locația are un singur OCT.

### Medici și optometriști (**Administrare → Medici și optometriști**)
**Adaugă specialist**:
- **Identificare**: **Nume afișat** (exact cum apare pe site, de exemplu „Dr. Ana Pop”), **Tip** (*Medic oftalmolog*, *Optometrist*, *Alt specialist*), **Limbi vorbite cu pacienții**, fotografie (JPG/PNG/WebP, minimum 200×200 px, maximum 5 MB; datele de localizare din fișier se elimină).
- **Profil public**: titlu profesional, competențe, prezentare (în română și maghiară).
- **Unde lucrează**: locațiile în care consultă.
- **Setări**: **Activ** (un specialist inactiv nu mai primește programări), **Afișat pe site**.
- Butoane în partea de sus: **Servicii și durate** și **Orar de lucru**.

> **Doar ce este confirmat.** Introduceți pe site doar medicii, serviciile și tarifele confirmate de client. Platforma nu conține date inventate despre firmă; profilurile marcate „(DEMO)” sunt doar pentru testare și se șterg înainte de live.

**Servicii și durate** (per medic, per locație): bifați serviciile oferite și, dacă e nevoie, suprascrieți **Durata (min)**, **Pacienți simultan**, **Pregătire/eliberare (min)**, **Preț (lei)**, **Aparatura necesară**. Tot aici setați **Programarea online în această locație**: *programabil cu minimum (ore înainte)*, *cel mult cu (zile înainte)*, **Pauză temporară la programarea online** (cu mesaj afișat) și **Anunță specialistul la fiecare programare online**.

**Fără servicii setate, medicul nu poate fi programat.**

---

## 5. Orare, concedii și excepții

### Orare de lucru (**Planificare → Orare de lucru**)
**Orar nou**: alegeți **Specialistul și locația**, **Valabil de la / până la** (gol = fără sfârșit), **Repetarea** (în fiecare săptămână la fel, sau alternând la 2–4 săptămâni, cu **prima săptămână a ciclului**), apoi pentru fiecare zi intervalele de lucru (**Dimineața**, **Înainte de masă**, **După masă**, **Seara**, suplimentare). Pentru fiecare interval: **Grila (min)** (de exemplu 15), dacă e deschis pentru programare online, serviciile permise și **Cabinetul**. Butonul **Copiază luni pe marți–vineri** accelerează completarea.

Verificări automate: sistemul refuză intervale suprapuse, atenționează când specialistul are program în alte locații în aceeași zi și arată că **fără orar, medicul nu poate fi programat**.

Când salvați un orar care lasă programări viitoare în afara programului, **acestea nu se modifică automat**: apare lista **programări viitoare care nu mai încap în program**. Contactați pacienții și mutați/anulați programările din calendar.

### Programul medicilor încărcat de la început
Orarul de bază al medicilor de la **Str. Gheorghe Doja**, **Fortuna**, **Reghin** și **Piața Trandafirilor** a fost introdus după programul comunicat de clinică. Medicii apar în **Medici și optometriști** (nepublicați pe site), iar orarele în **Orare de lucru** (denumite *Program de bază*). Pentru ca un medic să poată fi programat mai trebuie făcute două lucruri, pentru că serviciile lui nu au fost comunicate: bifați serviciile oferite în **Medici și optometriști → Servicii și durate** și, dacă doriți programare online, activați-o. Programul de la **Poștei** și de la **Piața Republicii** se introduce separat. Pe afișul de la Piața Trandafirilor, celulele marcate „alternativ” (Bódi Ildikó și Dr. Petrea Alexandra, miercuri) nu au fost încărcate: le introduceți din **Program săptămânal**.

### Program săptămânal (**Planificare → Program săptămânal**)
Pentru medicii al căror program se schimbă de la o săptămână la alta (de exemplu la Piața Republicii), orele se scriu de mână, pentru o singură săptămână:
1. Alegeți **Locația** și săptămâna (data oricărei zile din ea; săgețile ‹ › trec la săptămâna anterioară sau următoare).
2. Pentru fiecare medic și zi scrieți orele: `9-12`, `09:00-12:00` sau mai multe intervale cu virgulă (`9-12, 14-16`). O celulă goală înseamnă zi liberă.
3. **Copiază din săptămâna trecută** pornește de la programul săptămânii anterioare (nu salvează nimic); **Renunță la modificări** reîncarcă programul în vigoare.
4. **Salvează săptămâna**. Programul scris aici înlocuiește orarul de bază **doar în acea săptămână**; săptămâna următoare revine singur la orarul de bază (dacă nu scrieți un alt program). Medicii cu program special sunt marcați **program special**.
5. **Revino la orarul de bază pentru această săptămână** șterge programul special al săptămânii.

Calendarul și programarea online folosesc imediat noile ore, cu pasul locației (20 sau 30 de minute). Dacă există deja programări în afara noului program, ele nu se modifică: apare un mesaj cu numărul lor, iar ele trebuie verificate în calendar. Ecranul cere dreptul `schedules.manage` (administrator, manager de locație), pe locațiile atribuite.

### Tipărirea programului
Personalul poate tipări programarea unei zile, a unei săptămâni sau a unei luni din **Calendar → Tipărește programul** (PDF, pe locație și medic). Dreptul necesar este `appointments.view`, pe locațiile atribuite utilizatorului. Foaia conține numele și telefoanele pacienților; fiecare tipărire se înregistrează în jurnalul de securitate (acțiunea `calendar.printed`).

### Concedii și excepții (**Planificare → Concedii și excepții**)
**Adaugă concediu sau excepție**:
- **Tip**: *Indisponibil* (concediu, sărbătoare, închidere) sau *Program suplimentar*.
- **Motiv**: *Concediu*, *Sărbătoare legală*, *Curs / congres*, *Locație închisă*, *Altul*.
- **Cine**: un specialist sau **Toți specialiștii**; **Toate locațiile** sau una.
- **De la data / Până la data**; orele (gol = toată ziua); **Deschis pentru programare online** (pentru program suplimentar).
- **Programul suplimentar** se definește pentru un specialist, într-o locație, cu ore de început și sfârșit.

Introduceți **sărbătorile legale ale anului dinainte**, ca site-ul să nu ofere intervale în zilele libere.

---

## 6. Utilizatori și roluri

### Crearea unui cont (**Administrare → Utilizatori → Adaugă utilizator**)
1. Completați numele și emailul; alegeți **Limba** (interfața și emailurile).
2. Bifați **Rolurile** (permisiunile rezultă din toate rolurile bifate).
3. La **Locații**: bifați locațiile sau **Toate locațiile** (doar pentru conducere/administratori).
4. Pentru medici și optometriști, la **Profil de specialist** legați contul de profilul lui (agenda proprie, fișele pacienților proprii). Un profil poate fi legat de un singur cont.
5. **Creează și trimite invitația**: persoana primește un email cu butonul **Setează parola** (valabil 72 de ore). Invitația pleacă prin emailul aplicației (setările `MAIL_*` din `.env` sau SMTP-ul configurat la instalare), **nu** prin canalul de mesaje către pacienți. Dacă emailul aplicației nu este configurat, **Diagnostic → Email (SMTP)** avertizează și invitațiile, resetările de parolă și rapoartele nu pot pleca: configurați-l înainte de a crea conturi.

### Gestionarea unui cont existent
- **Retrimite invitația** (link nou de setare a parolei).
- **Închide toate sesiunile** (deconectează de pe toate dispozitivele).
- **Resetează 2FA**.
- **Activ / Inactiv**: dezactivarea închide imediat toate sesiunile. Nu vă puteți dezactiva propriul cont, iar platforma trebuie să aibă **cel puțin un superadministrator activ**.
- Ultima autentificare și starea 2FA se văd în secțiunea **Securitate**.

**Când pleacă un angajat:** dezactivați contul în aceeași zi.

### Roluri implicite
| Rol | Pentru cine | Diferențe esențiale |
|---|---|---|
| **Superadministrator** | administratorul platformei | totul, mai puțin datele clinice (se acordă explicit) |
| **Administrator operațional** | conducere operativă | pacienți, programări, mesaje, rapoarte, orare, nomenclatoare; fără utilizatori, sistem, CMS |
| **Manager locație** | șef de locație | ca recepția, plus rapoarte, unire dosare, export, gestionarea orarelor locației |
| **Recepție** | recepție | pacienți, programări, solicitări, mesaje; fără rapoarte, arhivare/unire |
| **Medic / Optometrist** | specialiști | agenda proprie, fișe medicale și prescripții **proprii** |
| **Asistent** | asistenți | programări, pacienți (fără CNP), documente |
| **Marketing** | marketing | solicitări, campanii, CMS, SEO; vede contacte eligibile, **nu** dosare |
| **Editor site** | conținut site | pagini, imagini, SEO, traduceri; fără acces la pacienți |

### Roluri personalizate (**Administrare → Roluri**)
**Adaugă rol** → denumire → bifați **Permisiunile** (tot ce nu este bifat este interzis). Permisiunile marcate **clinic** dau acces la date medicale și se acordă doar personalului medical. Modificările se aplică **imediat** și se jurnalizează. Rolurile de sistem nu se pot șterge; cele personalizate doar dacă nu au utilizatori. Rolul de superadministrator trebuie să păstreze gestionarea utilizatorilor și a rolurilor.

### Reguli utile
- Un utilizator care lucrează în mai multe locații primește doar locațiile necesare.
- Accesul la **indicatori agregați** (rapoarte) nu dă acces la documentele clinice.
- **Șabloanele de fișă** (**Administrare → Șabloane de fișă**) se validează de un medic coordonator cu dreptul `medical_records.templates`; până atunci fișele nu pot fi pornite. Acordați acest drept explicit unui medic.

---

## 7. Site-ul public (CMS)

Toate modificările de pagini se salvează ca **ciornă** și apar pe site **doar după publicare**.

### Pagini (**Site → Pagini**)
- **Pagină nouă**: titlul, **Tipul** (*Pagina principală*, *Pagină standard*, *Pagină legală*) și adresa (litere mici, cifre, cratime). Dacă schimbați adresa unei pagini publicate, adresa veche trimite automat (301) la cea nouă.
- Pagina se construiește din **secțiuni**: *Banner principal*, *Text*, *Text cu imagine*, *Galerie foto*, *Lista serviciilor*, *Lista medicilor*, *Lista punctelor de lucru*, *Ofertele active*, *Întrebări frecvente*, *Îndemn la programare*, *Formular de contact*, *Instrument educativ*. **Adaugă secțiunea**, deschideți-o pentru editare, schimbați ordinea cu săgețile.
- Listele de servicii/medici/locații/oferte se completează **automat** din datele publicate; editați doar titlul și introducerea.
- Formatarea textului: rând gol = paragraf nou; rândurile care încep cu „- ” devin listă; `**text**` = îngroșat. **HTML nu se acceptă.**
- Butonul unei secțiuni: scrieți `booking` pentru programare online, `page:cheie` pentru o pagină, sau o adresă care începe cu `/` sau `https://`.
- **Previzualizare** arată ultima ciornă salvată.
- **Publică** (necesită `cms.publish`) creează o **versiune**; în **Versiuni publicate** puteți **Readuce în ciornă** o versiune veche. **Renunță la modificările nepublicate** readuce ciorna la varianta publicată.
- Dacă o altă persoană a salvat între timp aceeași pagină, modificările dumneavoastră **nu se salvează** (ca să nu le suprascrie pe ale colegului); alegeți **Încarcă varianta salvată** și refaceți modificarea.
- **Pagini de bază** (acasă, politici) nu se pot șterge. Paginile șterse se pot restaura din **Afișează șterse**.

### SEO
La **Adresă și SEO**: **Titlu pentru Google** (până la 70 de caractere), **Descriere**, **Nu afișa pagina în motoarele de căutare**, imaginea la distribuirea pe rețele sociale. Doar persoanele cu drept SEO le pot modifica.

### Oferte, imagini, meniuri, redirecționări, contact
- **Oferte**: reducerile actuale, afișate pe pagina **Reduceri actuale** și în secțiunea *Ofertele active*.
- **Imagini**: **Încarcă imagini** (JPG/PNG/WebP, maximum 8 MB, minimum 300×200 px). Se optimizează automat, iar datele ascunse (locație, aparat) se elimină.
- **Meniuri**: structura meniului site-ului.
- **Redirecționări**: adrese vechi → adrese noi (important pentru SEO la trecerea de la WordPress).
- **Date de contact**: **Telefoane pentru programări** (câte unul pe rând, maximum 4), **Email de contact** (aici se trimit notificările despre mesajele din formularele site-ului, după configurarea emailului), date pentru **Fabrica de lentile**.

### Solicitările de pe site
Mesajele din formulare ajung în **Solicitări** (**Mesaj general**, **Întrebare despre lentile sau rame**, **Cerere de programare**, **Colaborare B2B**). Recepția le prelucrează; dumneavoastră verificați periodic că nu rămân **Noi** nerezolvate.

---

## 8. Traduceri (română și maghiară)

Toate ecranele și mesajele sunt în RO și HU. Textele se corectează fără a modifica codul.

### Editorul vizual
1. Apăsați **Editează traducerile** (sus, în dreapta, pe orice pagină a CRM-ului sau a site-ului).
2. Faceți clic pe un text marcat. Se deschide **Corectează traducerea**.
3. Scrieți varianta nouă. **Variabilele** (de exemplu `:name`) trebuie păstrate exact; altfel nu se salvează.
4. **Salvează ciorna** sau **Publică**. Ciornele nu sunt vizibile pentru ceilalți până la publicare.
5. **Revino la textul standard** șterge corectura. **Istoric** → **Restaurează ca ciornă** readuce o variantă veche.
Dacă același text apare la mai multe chei, alegeți cheia corectă; modificarea se aplică peste tot unde apare cheia.

### Centrul de traduceri (**Administrare → Traduceri**)
- Contoare: **Toate textele**, **Lipsă într-o limbă**, **Ciorne nepublicate**, **Corectate**.
- Filtre după text/cheie, **Modul**, **Pagina**.
- **Export** (CSV/XLSX, coloanele `key`, `ro`, `hu`) și **Import pentru revizie**: textele importate devin **ciorne**, iar variabilele sunt verificate. Util pentru revizia făcută de un traducător extern sau pentru mutarea textelor de pe test pe live.
- **Publică toate ciornele**: le face vizibile pe site și în CRM.
- Actualizările aplicației **nu suprascriu** corecturile dumneavoastră.
- Mesajele către pacienți au text separat pe limbă și se editează în **Comunicare → Șabloane**.
- **Observațiile medicale scrise de personal nu se traduc automat**, nici de platformă, nici prin servicii externe.

---

## 9. Comunicare: email, SMS, WhatsApp

### Regula de aur
**Un canal fără cont activ și complet apare „Neconfigurat” și nu trimite nimic. Regulile pornesc dezactivate.** Nicio programare nu generează mesaje până când configurați un canal **și** activați regula. Platforma nu simulează trimiteri reușite.

### Pașii de configurare
1. **Comunicare → Canale → Adaugă un cont**: alegeți furnizorul (*Server SMTP* pentru email, *Twilio* pentru SMS, *WhatsApp Business Cloud API (Meta)* pentru WhatsApp), **Denumire internă**, **Expeditor** și datele de acces (se păstrează criptat).
   - Pentru Twilio și WhatsApp, copiați **adresa de notificare** afișată în ecranul contului în setările furnizorului. Site-ul trebuie să fie accesibil prin HTTPS, iar `APP_URL` trebuie să fie exact adresa publică.
   - La instalare, butonul de verificare SMTP testează doar conectarea, fără a trimite mesaje.
2. **Șabloane mesaje**: textul pe limbă (RO/HU), cu variabile; **Previzualizare cu date fictive**. Pentru SMS vedeți numărul de caractere și segmente (diacriticele reduc segmentul de la 160 la 70 de caractere; există opțiunea **Trimite SMS-ul fără diacritice**). **WhatsApp acceptă doar șabloane aprobate de Meta**: completați **Numele șablonului aprobat de Meta** și urmăriți **Starea aprobării**; orice modificare a textului cere reaprobare.
3. **Reguli de trimitere**: pentru fiecare tip de mesaj (*Cerere de programare primită*, *Confirmarea programării*, *Programare mutată*, *Programare anulată*, *Reminder programare*, *Rechemare la control*) alegeți **Activ**, **Canalele în ordine** (al doilea canal se folosește doar dacă primul a eșuat definitiv) și **cu câte ore înainte** pentru remindere.
   - **Interval de liniște**: remindere, rechemări și mesaje comerciale nu pleacă în acest interval; confirmările pleacă imediat.
   - **Maximum mesaje comerciale pe pacient în 7 zile**.
4. În ecranul contului, folosiți **Trimite un mesaj de test**: introduceți **Destinatar pentru test** (propriul număr sau email). Se trimite un mesaj real doar către acel destinatar, iar rezultatul și „Ultimul test” se afișează. Faceți testul înainte de a activa reguli.

### Jurnalul mesajelor
**Jurnal mesaje**: destinatar, canal, tip, status (*În așteptare*, *Acceptat de furnizor*, *Trimis*, *Livrat*, *Eșuat*, *Rezultat neconfirmat*, *Anulat*, *Netrimis*), cost estimat/raportat și evenimente. „Acceptat” nu înseamnă „livrat”. **Rezultat neconfirmat** nu se retrimite automat: verificați întâi la furnizor.
Motive frecvente pentru **Netrimis**: canal neconfigurat, lipsă șablon aprobat, pacientul nu are contact pe canal, **nu are acord**, limita săptămânală de mesaje comerciale, programarea s-a schimbat între timp.

### Campanii (mesaje comerciale)
**Comunicare → Campanii → Campanie nouă**: denumire, canal, **limbile pacienților**, **locația principală** (fără selecție = toate), conținut. Segmentarea se face **doar** după limbă și locație, **niciodată** după date medicale. Ținta sunt doar pacienții **cu acord** pe canalul respectiv.
- Emailurile comerciale trebuie să conțină `{unsubscribe_link}`; pentru SMS/WhatsApp includeți instrucțiunea de dezabonare (de exemplu „Răspundeți STOP”).
- **Trimite un test**, apoi **Programează trimiterea**. Se poate pune **Pauză**, **Reia** sau **Oprește definitiv** (mesajele netrimise se anulează). O campanie pornită nu se mai modifică.
- Deschiderile emailurilor **nu se măsoară**.
- Pacientul se poate dezabona din link; mesajele operaționale continuă.

### Site de test
Pe un site de test, mesajele pleacă **doar** către adresele și numerele de test trecute la instalare; restul apar ca **Netrimis – site de test**.

---

## 10. Rapoarte

**Rapoarte** necesită `reports.view`; exportul cere `reports.export`.
- **Filtre**: **De la / Până la**, perioade rapide (**Azi**, **7 zile**, **Luna aceasta**, **Luna trecută**, **Anul acesta**), **Data folosită** (*data consultației* sau *data creării programării*), **Comparație** (*perioada anterioară* sau *aceeași perioadă, anul trecut*), iar la **Mai multe filtre**: locații, medici, servicii, statusuri, surse, limbă, pacienți noi/reveniți.
- **Filtre salvate**: dați un nume și salvați-le pentru reutilizare.
- **File**: **Sinteză**, **Locații**, **Specialiști**, **Servicii**, **Locație × specialist**, **Grad de ocupare**, **Evoluție**, **Zile și ore**, **Surse**, **Programări (detaliu)**. Apăsați pe un nume pentru detalii.
- **Export**: **XLSX**, **CSV**, **PDF**. Fișierele sunt private, se descarcă doar de cel care le-a cerut și se șterg după 7 zile. Exporturile se jurnalizează.
- **Rapoarte trimise periodic**: abonări la rapoarte (necesită cronul activ).
- Definițiile indicatorilor (rata anulărilor, ocuparea etc.) sunt afișate sub cifre. **Pacienții distincți pe rânduri nu se adună.**
- Ocuparea se calculează din orarele definite: orare incomplete dau cifre false.

---

## 11. Sistem

Toate paginile din grupul **Sistem** sunt doar pentru superadministrator.

### Diagnostic
Verificările sunt grupate pe teme și fiecare indică ce de făcut când e roșie: **versiune, PHP, bază de date**; **modul de depanare** (`APP_DEBUG` trebuie să fie `false`); **HTTPS**; **structura bazei de date** (migrări neaplicate); **mod mentenanță**; **fișierul cu codul de instalare** (trebuie șters); **cron** (ultima rulare; avertizează dacă lipsește de peste 5 minute); **coada de lucrări** și **lucrările eșuate**; **email (SMTP)**; **canalele email/SMS/WhatsApp pentru pacienți**; **mesajele eșuate sau neconfirmate** din ultimele 7 zile; **erorile din ultimele 24 de ore**; **spațiul liber pe disc**; **ultimul backup** și **backup-ul zilnic**; **ultima actualizare**, **cheile de semnare** și **tokenul de recuperare**. Deschideți-l:
- după instalare și după fiecare actualizare;
- când pacienții raportează că nu primesc mesaje;
- săptămânal, ca rutină.

### Cronul
Platforma are nevoie de **un singur cron, la fiecare minut**, cu linia afișată la finalul instalării. El rulează expirarea cererilor, coada de emailuri și exporturi, `messages:send` (remindere, campanii), rapoartele periodice, curățarea exporturilor vechi și backup-ul zilnic. **Fără cron nu pleacă remindere și nu expiră cererile neconfirmate.**

### Backup (**Sistem → Backup**)
- **Ce conține**: baza de date, fișierele încărcate și documentele pacienților. Este **criptat** (cu o cheie derivată din `APP_KEY`) și **verificat** (sume SHA-256).
- **Fă un backup acum**: backup manual, oricând. Tipurile din listă: *Manual*, *Zilnic*, *Înainte de actualizare*, *Înainte de restaurare*.
- **Backup zilnic**: bifați **Activ** și alegeți **Ora** (ora clinicii, prin cron); se păstrează ultimele 7 backup-uri regulate.
- **Verifică** controlează dacă un backup este complet și intact; un backup marcat „incomplet sau modificat” nu se folosește la restaurare.
- **Descarcă** o copie periodic și păstrați-o **în afara serverului** (descărcarea se jurnalizează). **Șterge** elimină definitiv un backup.
- **Restaurează**: cere confirmarea scrisă „RESTAUREAZĂ”. Înainte se face automat un backup al stării curente („Înainte de restaurare”), deci restaurarea se poate anula. **Tot ce s-a introdus după data backup-ului se pierde din aplicație.** Alegeți momentul când clinica nu lucrează.
- Pe un server nou: instalați aceeași versiune, puneți în `.env` **`APP_KEY` veche**, copiați backup-ul și restaurați (detalii în `DEPLOYMENT.md`).
- Testați restaurarea cel puțin o dată, pe un site de test.

### Actualizări (**Sistem → Actualizări**)
1. Primiți de la furnizor `optica-<versiune>-update.zip`.
2. **Alegeți fișierul.** De la versiunea 0.6.0-rc3, pachetul se verifică singur imediat ce a fost încărcat (în versiunile mai vechi apăsați și **Verifică pachetul**). Se controlează semnătura (cheia furnizorului), versiunea, PHP, spațiul și integritatea fiecărui fișier. Un pachet nevalid este respins, cu motivul, și rămâne în istoric. **Pachetul de actualizare** (`…-update.zip`) este cel care se încarcă aici; arhiva de **instalare** (`…-install.zip`) nu se folosește la actualizare și este respinsă cu „Pachetul nu conține un manifest valid”.
3. Citiți versiunile și changelogul (RO/HU), apoi apăsați **Pornește actualizarea** **doar** când clinica nu lucrează și confirmați („Aplicația va fi indisponibilă pentru ceilalți utilizatori pe durata actualizării”).
4. Actualizarea face singură: backup → **mod mentenanță** (vizitatorii văd 503) → fișiere → migrări → permisiuni noi → verificări → ieșire din mentenanță. Rămâneți pe pagină; dacă o închideți, actualizarea se poate relua.
5. La eroare, aplicația **revine automat** la starea dinainte (fișiere și bază de date).
6. Dacă aplicația nu mai pornește: **`/recovery.php`**, cu tokenul de recuperare, permite restaurarea stării dinaintea actualizării și ieșirea din mentenanță. 5 încercări greșite blochează adresa IP 15 minute.
7. După actualizare: **Diagnostic**, apoi o verificare rapidă a site-ului și a calendarului.

### Import de date (**Sistem → Import date**)
Pentru mutarea pacienților și programărilor din Evolvo (CSV sau XLSX). **Datele clinice nu se importă prin acest ecran.**
1. Ordinea: **pacienții**, apoi **programările** (legate prin ID-ul extern al pacientului). Locațiile, medicii și serviciile trebuie să existe deja; cele lipsă sunt raportate, nu create.
2. Pași: încărcare → asocierea coloanelor → previzualizare → **simulare obligatorie** (nu scrie nimic) → import în loturi → raport CSV de reconciliere.
3. Importul este **repetabil**: un pacient deja importat se completează doar în câmpurile goale; același CNP leagă înregistrarea de pacientul existent; nume + telefon sau dată de naștere marchează un **posibil duplicat** pentru decizie manuală.
4. Programările importate **nu trimit mesaje** (trecute: niciodată; viitoare: doar dacă bifați opțiunea).
5. Păstrați fișierul original pe perioada convenită cu clinica.
6. **Nu rulați importul final pe live fără o repetiție pe site-ul de test.** Maparea coloanelor Evolvo se finalizează când se primesc exporturile reale.

---

## 12. Rutine recomandate

### Zilnic
- **Solicitări** noi și programările **În așteptare** (cererile neconfirmate expiră în 24 de ore).
- Programările afectate de modificări de orar.
- **Jurnal mesaje**: mesaje **Eșuate** sau **Netrimise**.

### Săptămânal
- **Diagnostic**: cron, backup, spațiu, ultimele erori.
- Verificați că backup-ul zilnic s-a făcut și **descărcați o copie** în afara serverului.
- Trecerea în revistă a conturilor noi și a celor ale persoanelor plecate.

### Lunar / trimestrial
- Introduceți **concediile și sărbătorile** pentru perioada următoare.
- Revizuiți **rolurile și permisiunile**: cine mai are acces la ce.
- Testați **restaurarea** pe un site de test.
- Verificați că **textele și ofertele** de pe site sunt la zi.
- Aplicați **actualizările** primite de la furnizor.

### La plecarea unui angajat / la schimbarea rolului
Dezactivați contul sau schimbați rolul și locațiile **în aceeași zi**; folosiți **Închide toate sesiunile**.

---

## 13. Probleme frecvente

| Problemă | Cauză probabilă | Ce faceți |
|---|---|---|
| Nu pleacă niciun mesaj | canal neconfigurat, regulă dezactivată, cron oprit, site de test | **Canale** → starea contului; **Reguli** → Activ; **Diagnostic** → cron; verificați dacă site-ul e marcat „de test” |
| Remindere duble sau lipsă | două canale configurate în ordine greșită, cron nerulat | revedeți **Reguli de trimitere**, **Interval de liniște** |
| Pacienții nu găsesc intervale pe site | lipsă orar, lipsă servicii pe medic, programare online oprită/pauză, locație inactivă, concediu | verificați **Orar**, **Servicii și durate**, **Programarea online în această locație**, **Concedii** |
| Programările online expiră | nu sunt confirmate în 24 de ore | confirmare automată pe locație, sau recepția verifică mai des |
| Un utilizator nu vede un meniu | rolul nu are permisiunea | **Roluri**: bifați permisiunea; apoi reautentificare |
| Un utilizator nu vede o locație | locația nu este atribuită | **Utilizatori** → **Locații** |
| „Nu aveți acces la nicio locație” în calendar | utilizator fără locații | atribuiți locațiile |
| Utilizator blocat la autentificare | 5 încercări greșite sau 2FA pierdut | așteptați 5 minute; **Resetează 2FA**; **Retrimite invitația** |
| Medicul nu poate începe o fișă | contul nu este legat de profilul de specialist, sau nu există șablon validat | legați profilul; un medic coordonator validează șablonul |
| Pagina de site nu s-a schimbat | modificarea este doar **ciornă** | **Publică** |
| Traducerea nu se aplică | este **ciornă** | **Publică** sau **Publică toate ciornele** |
| Actualizare respinsă | semnătură, versiune sau spațiu | citiți motivul afișat; cereți pachetul corect de la furnizor |
| Aplicația nu pornește după o actualizare | actualizare întreruptă | `/recovery.php` cu tokenul de recuperare |
| Eroare 500 pe orice pagină | permisiuni pe `storage/`, versiune PHP, `.env` | **Diagnostic** dacă mai merge; altfel verificați `storage/logs/` din File Manager și contactați furnizorul |
| `https://domeniu/.env` se deschide | document root greșit | oprire imediată: contactați furnizorul; `.env` trebuie să răspundă 403/404 |

---

## 14. Protecția datelor (rezumat pentru administrator)

- Datele personale sunt prelucrate pentru programări, tratament și comunicări operaționale. **Mesajele comerciale cer acord explicit**, pe canal, păstrat cu dată și sursă.
- **Acces minim**: acordați roluri și locații strict necesare; revizuiți periodic.
- **Fișele medicale, prescripțiile și CNP-urile sunt criptate** în baza de date; accesările lor se jurnalizează.
- **Documentele private** ale pacienților nu sunt accesibile prin adresă publică; se descarcă numai prin aplicație.
- **Backup-urile sunt criptate**; păstrați `APP_KEY` separat.
- Cereri ale pacienților (acces, rectificare, ștergere, portabilitate) se tratează conform procedurii clinicii și a responsabilului cu protecția datelor; aplicația nu automatizează ștergerea definitivă. Un dosar se poate **arhiva** (nu mai apare în căutări, datele se păstrează).
- **Jurnalul de audit** (cine a deschis un dosar, a exportat, a schimbat drepturi) se înregistrează în baza de date; **momentan nu are un ecran de consultare în CRM**. Pentru o verificare cerută de clinică sau de o autoritate, cereți furnizorului un extras.
- **Politicile de retenție** (cât timp se păstrează documentele, jurnalele și backup-urile) trebuie stabilite împreună cu clinica; sunt încă de definit (PROGRESS.md, SEC-05).
- Datele **demonstrative** (marcate „DEMO”) nu trebuie să existe pe instalarea live.

---

## 15. Trecerea de la site-ul de test la live

(Rezumat; pașii tehnici sunt în `DEPLOYMENT.md`.)
1. Beneficiarul aprobă site-ul de test.
2. Backup al site-ului actual (WordPress).
3. **Instalare nouă, separată**, din același pachet aprobat, **fără** opțiunea „de test” și **fără** date demonstrative.
4. Configurare: locații, medici reali, orare, servicii, utilizatori, canale de mesaje.
5. Mutarea textelor corectate pe test prin **Export / Import** în Centrul de traduceri.
6. Import final din Evolvo, cu simulare și reconciliere.
7. Comutarea domeniului (document root) și verificarea redirecționărilor SEO.
8. Verificare pe live: pagini, programare online, autentificare CRM, **Diagnostic**.
9. Site-ul vechi rămâne neatins până la confirmare; revenirea înseamnă doar schimbarea înapoi a document rootului.
