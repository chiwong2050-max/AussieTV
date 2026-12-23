/* Aussie TV extras 20261205: honest check labels, official links + report buttons, menu/content/viewing-country settings,
   searchable language picker (own-script names), saved + recently opened, family share link, trust links.
   No tracking, no account. Everything is kept in this browser (localStorage). Undo: /root/bk/aussietv-report-fixes-20261205/UNDO.sh */
(function(){
"use strict";
if(window.ATVX)return;
var D=document,H=D.documentElement,W=window;
var S=null,SREADY=false;
function $(s,r){return(r||D).querySelector(s)}
function $$(s,r){return[].slice.call((r||D).querySelectorAll(s))}
function lsg(k,d){try{var v=localStorage.getItem(k);return v===null?d:JSON.parse(v)}catch(e){return d}}
function lss(k,v){try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}}
function esc(s){return String(s==null?"":s).replace(/[&<>"']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]})}
function norm(s){s=String(s||"").toLowerCase();try{s=s.normalize("NFD").replace(/[\u0300-\u036f]/g,"")}catch(e){}return s.replace(/[.\u3002]+$/,"").trim()}
function el(t,c,x){var e=D.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
var PL=(H.lang||"en").toLowerCase().split("-")[0];

/* ---------- languages: code|endonym|English|romanised/alternative spellings ---------- */
var LT=("en|English|English|american english,british english,engilsh,engish,inglese,ingles\nzh|中文|Chinese|mandarin,cantonese,putonghua,zhongwen,guoyu,hanyu,yue,粤语,普通话,hokkien,chinese simplified,chinese traditional,简体中文,繁體中文\nes|Español|Spanish|espanol,castellano,espanish,latino\nfr|Français|French|francais,francaise\nde|Deutsch|German|deutch,gernan,allemand,aleman\nit|Italiano|Italian|\npt|Português|Portuguese|portugues,brazilian portuguese,brasileiro\nru|Русский|Russian|russkiy,russkij,русский\nja|日本語|Japanese|nihongo\nko|한국어|Korean|hangugeo,hangul\nar|العربية|Arabic|arabi,arabiyya,al arabiyya\nhi|हिन्दी|Hindi|hindustani\nbn|বাংলা|Bengali|bangla\nur|اردو|Urdu|\npa|ਪੰਜਾਬੀ|Punjabi|panjabi\nta|தமிழ்|Tamil|thamizh\nte|తెలుగు|Telugu|\nmr|मराठी|Marathi|\ngu|ગુજરાતી|Gujarati|\nkn|ಕನ್ನಡ|Kannada|\nml|മലയാളം|Malayalam|\nne|नेपाली|Nepali|\nsi|සිංහල|Sinhala|sinhalese\nfa|فارسی|Persian|farsi,parsi\nps|پښتو|Pashto|pashtu\nku|Kurdî / کوردی|Kurdish|kurdi,kurmanji,sorani\nhe|עברית|Hebrew|ivrit\ntr|Türkçe|Turkish|turkce\nel|Ελληνικά|Greek|ellinika,ellenika\nvi|Tiếng Việt|Vietnamese|tieng viet\nth|ไทย|Thai|phasa thai\nid|Bahasa Indonesia|Indonesian|bahasa\nms|Bahasa Melayu|Malay|melayu\ntl|Filipino|Filipino|tagalog,pilipino,fil\nceb|Cebuano|Cebuano|bisaya\njv|Basa Jawa|Javanese|\nmy|မြန်မာ|Burmese|myanmar\nkm|ខ្មែរ|Khmer|cambodian\nlo|ລາວ|Lao|\nmn|Монгол|Mongolian|\nkk|Қазақша|Kazakh|\nuz|Oʻzbekcha|Uzbek|\nky|Кыргызча|Kyrgyz|\naz|Azərbaycanca|Azerbaijani|azeri\nhy|Հայերեն|Armenian|\nka|ქართული|Georgian|\nnl|Nederlands|Dutch|hollands,flemish\npl|Polski|Polish|\nuk|Українська|Ukrainian|ukrainska\ncs|Čeština|Czech|cestina\nsk|Slovenčina|Slovak|\nhu|Magyar|Hungarian|\nro|Română|Romanian|romana,moldovian,moldovan\nbg|Български|Bulgarian|\nsr|Српски|Serbian|srpski\nhr|Hrvatski|Croatian|croatia\nbs|Bosanski|Bosnian|\nsl|Slovenščina|Slovenian|slovene\nmk|Македонски|Macedonian|\nsq|Shqip|Albanian|\nsv|Svenska|Swedish|\nda|Dansk|Danish|\nno|Norsk|Norwegian|bokmal,nynorsk\nfi|Suomi|Finnish|\nis|Íslenska|Icelandic|\nfo|Føroyskt|Faroese|\net|Eesti|Estonian|\nlv|Latviešu|Latvian|\nlt|Lietuvių|Lithuanian|\nca|Català|Catalan|catala\neu|Euskara|Basque|\ngl|Galego|Galician|\nmt|Malti|Maltese|\nlb|Lëtzebuergesch|Luxembourgish|letzebuergesch\nga|Gaeilge|Irish|\ncy|Cymraeg|Welsh|\naf|Afrikaans|Afrikaans|\nsw|Kiswahili|Swahili|kikuyu\nam|አማርኛ|Amharic|\nti|ትግርኛ|Tigrinya|\nso|Soomaali|Somali|\nha|Hausa|Hausa|\nyo|Yorùbá|Yoruba|\nig|Igbo|Igbo|\nzu|isiZulu|Zulu|\nxh|isiXhosa|Xhosa|\nny|Chichewa|Chichewa|nyanja\nmg|Malagasy|Malagasy|\nlg|Luganda|Luganda|\nak|Akan|Akan|twi\nff|Fulfulde|Fulani|fula,pulaar\nht|Kreyòl ayisyen|Haitian Creole|creole,haitian,kreyol\nmi|Te Reo Māori|Māori|maori,te reo\nsm|Gagana Samoa|Samoan|\nto|Lea fakatonga|Tongan|\nfj|Vosa Vakaviti|Fijian|\ndv|ދިވެހި|Dhivehi|maldivian\nsd|سنڌي|Sindhi|\nug|ئۇيغۇرچە|Uyghur|\nbo|བོད་སྐད་|Tibetan|\nyua|Maaya t’aan|Yucatec Maya|maya\ncnr|Crnogorski|Montenegrin|montenegro").split("\n").map(function(l){var p=l.split("|");return{c:p[0],e:p[1],n:p[2],a:(p[3]||"").split(",").filter(Boolean)}});
var LBY={},NM={};
LT.forEach(function(x){LBY[x.c]=x;NM[norm(x.n)]=x.c;NM[norm(x.e)]=x.c;x.a.forEach(function(a){NM[norm(a)]=x.c})});
var LCA={cmn:"zh",yue:"zh",hak:"zh",nan:"zh",iw:"he",nb:"no",nn:"no",fil:"tl",in:"id",ji:"yi"};
var RTL={ar:1,fa:1,ur:1,he:1,ps:1,sd:1,ug:1,dv:1,ku:0};
function grp(it){
 if(!it)return null;var l=norm(it.l);
 if(l&&NM[l])return NM[l];
 var lc=String(it.lc||"").toLowerCase();
 if(lc&&lc!=="und"&&lc!=="zxx"&&lc!=="mul"){lc=LCA[lc]||lc.split("-")[0];return lc}
 if(l){var w=l.split(/[^\p{L}\p{N}]+/u);for(var i=0;i<w.length;i++){if(w[i].length>=4&&NM[w[i]])return NM[w[i]]}}
 return null;
}

/* ---------- words (short; other languages fall back to English) ---------- */
var K="rep off save saved det ok lnk reg down unv none plays opens from set ml cl vc vcn chg add srch done def fam auto skip".split(" ");
var T={
en:["Report a problem","Official site","Save","Saved","Details","Recently checked","Link recently checked","May be region restricted","Not responding when last checked","Couldn't be checked automatically","Not yet checked","Plays here","Opens on the official site","From","Settings","Menu language","Languages I watch or listen to","Where I'm watching from","\"From Australia\" means the channel is based there. \"Available in Australia\" means you can watch it there. These can differ, because some streams only work in their home country.","Change","Add a language","Search languages","Done","Use my browser's defaults","Help my family set this up","Automatic","Not set"],
es:["Informar de un problema","Sitio oficial","Guardar","Guardado","Detalles","Comprobado hace poco","Enlace comprobado hace poco","Puede tener restricción regional","Sin respuesta en la última comprobación","No se pudo comprobar automáticamente","Aún no comprobado","Se ve aquí","Se abre en el sitio oficial","De","Ajustes","Idioma del menú","Idiomas en los que veo o escucho","Desde dónde veo","«De Australia» significa que el canal tiene sede allí. «Disponible en Australia» significa que puede verse allí. Pueden ser distintos, porque algunas emisiones solo funcionan en su país de origen.","Cambiar","Añadir un idioma","Buscar idiomas","Listo","Usar los valores de mi navegador","Ayuda a mi familia a configurarlo","Automático","Sin definir"],
fr:["Signaler un problème","Site officiel","Enregistrer","Enregistré","Détails","Vérifié récemment","Lien vérifié récemment","Peut être soumis à des restrictions régionales","Ne répondait pas à la dernière vérification","Impossible à vérifier automatiquement","Pas encore vérifié","Lecture ici","S’ouvre sur le site officiel","De","Réglages","Langue du menu","Langues que je regarde ou écoute","Pays depuis lequel je regarde","« D’Australie » signifie que la chaîne y est basée. « Disponible en Australie » signifie qu’on peut la regarder là-bas. Ce n’est pas toujours pareil : certains flux ne fonctionnent que dans leur pays d’origine.","Modifier","Ajouter une langue","Rechercher une langue","Terminé","Utiliser les réglages de mon navigateur","Aider ma famille à configurer","Automatique","Non défini"],
de:["Problem melden","Offizielle Website","Speichern","Gespeichert","Details","Kürzlich geprüft","Link kürzlich geprüft","Möglicherweise regional eingeschränkt","Bei der letzten Prüfung keine Antwort","Konnte nicht automatisch geprüft werden","Noch nicht geprüft","Läuft hier","Öffnet auf der offiziellen Website","Aus","Einstellungen","Menüsprache","Sprachen, die ich sehe oder höre","Von wo ich schaue","„Aus Australien“ heißt, der Sender sitzt dort. „In Australien verfügbar“ heißt, man kann ihn dort sehen. Das kann abweichen, weil manche Streams nur im Heimatland laufen.","Ändern","Sprache hinzufügen","Sprachen suchen","Fertig","Browser-Einstellungen verwenden","Meiner Familie beim Einrichten helfen","Automatisch","Nicht festgelegt"],
it:["Segnala un problema","Sito ufficiale","Salva","Salvato","Dettagli","Controllato di recente","Link controllato di recente","Potrebbe avere restrizioni regionali","Non rispondeva all’ultimo controllo","Non verificabile automaticamente","Non ancora controllato","Si guarda qui","Si apre sul sito ufficiale","Da","Impostazioni","Lingua del menu","Lingue che guardo o ascolto","Da dove guardo","«Dall’Australia» significa che il canale ha sede lì. «Disponibile in Australia» significa che si può guardare lì. Le due cose possono differire, perché alcuni flussi funzionano solo nel paese d’origine.","Cambia","Aggiungi una lingua","Cerca lingue","Fatto","Usa le impostazioni del browser","Aiuta la mia famiglia a configurare","Automatico","Non impostato"],
pt:["Reportar um problema","Site oficial","Guardar","Guardado","Detalhes","Verificado recentemente","Link verificado recentemente","Pode ter restrição regional","Sem resposta na última verificação","Não foi possível verificar automaticamente","Ainda não verificado","Reproduz aqui","Abre no site oficial","De","Definições","Idioma do menu","Idiomas que vejo ou ouço","De onde estou a ver","“Da Austrália” significa que o canal é de lá. “Disponível na Austrália” significa que pode ser visto lá. Podem ser diferentes, porque alguns streams só funcionam no país de origem.","Alterar","Adicionar um idioma","Pesquisar idiomas","Concluído","Usar as predefinições do navegador","Ajudar a minha família a configurar","Automático","Não definido"],
zh:["报告问题","官方网站","收藏","已收藏","详情","近期已检查","链接近期已检查","可能有地区限制","上次检查时无响应","无法自动检查","尚未检查","在此播放","在官方网站打开","来自","设置","菜单语言","我观看或收听的语言","我所在的观看地区","“来自澳大利亚”表示该频道的总部在那里。“在澳大利亚可看”表示你在那里能够观看。两者可能不同，因为有些直播只能在其所属国家观看。","更改","添加语言","搜索语言","完成","使用浏览器默认设置","帮我的家人设置","自动","未设置"],
ja:["問題を報告","公式サイト","保存","保存済み","詳細","最近確認済み","リンクを最近確認","地域制限の可能性があります","前回の確認時に応答なし","自動では確認できませんでした","未確認","ここで再生","公式サイトで開く","国","設定","メニューの言語","視聴・聴取する言語","視聴している国","「オーストラリア発」はチャンネルの拠点がそこにあるという意味です。「オーストラリアで視聴可能」はそこで見られるという意味です。配信によっては本国でしか見られないため、両者は異なることがあります。","変更","言語を追加","言語を検索","完了","ブラウザの設定を使う","家族の設定を手伝う","自動","未設定"],
ko:["문제 신고","공식 사이트","저장","저장됨","자세히","최근 확인됨","링크 최근 확인됨","지역 제한이 있을 수 있음","마지막 확인 때 응답 없음","자동으로 확인할 수 없음","아직 확인 안 됨","여기서 재생","공식 사이트에서 열기","국가","설정","메뉴 언어","시청·청취 언어","시청하는 국가","“호주 출신”은 채널 본사가 호주에 있다는 뜻이고, “호주에서 시청 가능”은 그곳에서 볼 수 있다는 뜻입니다. 일부 스트림은 본국에서만 작동하므로 둘은 다를 수 있습니다.","변경","언어 추가","언어 검색","완료","브라우저 기본값 사용","가족 설정 돕기","자동","설정 안 함"],
ar:["الإبلاغ عن مشكلة","الموقع الرسمي","حفظ","تم الحفظ","التفاصيل","تم التحقق مؤخرًا","تم التحقق من الرابط مؤخرًا","قد يكون مقيّدًا بحسب المنطقة","لم يستجب عند آخر فحص","تعذّر الفحص تلقائيًا","لم يُفحص بعد","يعمل هنا","يفتح على الموقع الرسمي","من","الإعدادات","لغة القائمة","اللغات التي أشاهدها أو أستمع إليها","من أين أشاهد","«من أستراليا» تعني أن القناة مقرها هناك، و«متاح في أستراليا» تعني أنه يمكنك مشاهدتها هناك. وقد يختلف الأمران لأن بعض البث يعمل فقط في بلده الأصلي.","تغيير","إضافة لغة","ابحث عن لغة","تم","استخدام إعدادات المتصفح","ساعد عائلتي على الإعداد","تلقائي","غير محدد"],
vi:["Báo lỗi","Trang chính thức","Lưu","Đã lưu","Chi tiết","Mới kiểm tra","Liên kết mới kiểm tra","Có thể bị giới hạn theo khu vực","Không phản hồi ở lần kiểm tra gần nhất","Không thể kiểm tra tự động","Chưa kiểm tra","Phát tại đây","Mở trên trang chính thức","Từ","Cài đặt","Ngôn ngữ menu","Ngôn ngữ tôi xem hoặc nghe","Tôi đang xem từ đâu","“Từ Úc” nghĩa là kênh có trụ sở ở đó. “Có thể xem tại Úc” nghĩa là bạn xem được ở đó. Hai điều này có thể khác nhau vì một số luồng chỉ hoạt động ở nước sở tại.","Đổi","Thêm ngôn ngữ","Tìm ngôn ngữ","Xong","Dùng mặc định của trình duyệt","Giúp gia đình tôi cài đặt","Tự động","Chưa đặt"],
hi:["समस्या बताएँ","आधिकारिक साइट","सहेजें","सहेजा गया","विवरण","हाल ही में जाँचा गया","लिंक हाल ही में जाँचा गया","क्षेत्रीय पाबंदी हो सकती है","पिछली जाँच में जवाब नहीं मिला","अपने आप जाँचा नहीं जा सका","अभी तक नहीं जाँचा गया","यहीं चलता है","आधिकारिक साइट पर खुलता है","देश","सेटिंग्स","मेनू की भाषा","जिन भाषाओं में मैं देखता/सुनता हूँ","मैं कहाँ से देख रहा हूँ","“ऑस्ट्रेलिया से” का मतलब है कि चैनल वहाँ का है। “ऑस्ट्रेलिया में उपलब्ध” का मतलब है कि आप उसे वहाँ देख सकते हैं। ये अलग हो सकते हैं, क्योंकि कुछ स्ट्रीम सिर्फ़ अपने देश में चलती हैं।","बदलें","भाषा जोड़ें","भाषाएँ खोजें","हो गया","ब्राउज़र की डिफ़ॉल्ट सेटिंग इस्तेमाल करें","मेरे परिवार की सेटिंग में मदद करें","स्वचालित","तय नहीं"],
el:["Αναφορά προβλήματος","Επίσημος ιστότοπος","Αποθήκευση","Αποθηκεύτηκε","Λεπτομέρειες","Ελέγχθηκε πρόσφατα","Ο σύνδεσμος ελέγχθηκε πρόσφατα","Μπορεί να έχει περιορισμούς περιοχής","Δεν ανταποκρινόταν στον τελευταίο έλεγχο","Δεν ήταν δυνατός ο αυτόματος έλεγχος","Δεν έχει ελεγχθεί ακόμη","Παίζει εδώ","Ανοίγει στον επίσημο ιστότοπο","Από","Ρυθμίσεις","Γλώσσα μενού","Γλώσσες που βλέπω ή ακούω","Από πού παρακολουθώ","«Από την Αυστραλία» σημαίνει ότι το κανάλι εδρεύει εκεί. «Διαθέσιμο στην Αυστραλία» σημαίνει ότι μπορείτε να το δείτε εκεί. Μπορεί να διαφέρουν, γιατί κάποιες μεταδόσεις λειτουργούν μόνο στη χώρα τους.","Αλλαγή","Προσθήκη γλώσσας","Αναζήτηση γλωσσών","Έτοιμο","Χρήση των ρυθμίσεων του προγράμματος περιήγησης","Βοηθήστε την οικογένειά μου να το ρυθμίσει","Αυτόματο","Δεν έχει οριστεί"],
ru:["Сообщить о проблеме","Официальный сайт","Сохранить","Сохранено","Подробности","Недавно проверено","Ссылка недавно проверена","Возможны региональные ограничения","Не отвечал при последней проверке","Не удалось проверить автоматически","Ещё не проверено","Играет здесь","Откроется на официальном сайте","Страна","Настройки","Язык меню","Языки, на которых я смотрю или слушаю","Откуда я смотрю","«Из Австралии» значит, что канал находится там. «Доступно в Австралии» значит, что его можно смотреть там. Это может отличаться: некоторые трансляции работают только в своей стране.","Изменить","Добавить язык","Поиск языка","Готово","Использовать настройки браузера","Помочь моей семье настроить","Автоматически","Не задано"],
tr:["Sorun bildir","Resmî site","Kaydet","Kaydedildi","Ayrıntılar","Yakın zamanda kontrol edildi","Bağlantı yakın zamanda kontrol edildi","Bölge kısıtlaması olabilir","Son kontrolde yanıt vermedi","Otomatik olarak kontrol edilemedi","Henüz kontrol edilmedi","Burada oynar","Resmî sitede açılır","Ülke","Ayarlar","Menü dili","İzlediğim veya dinlediğim diller","Nereden izliyorum","“Avustralya’dan” kanalın merkezinin orada olduğu anlamına gelir. “Avustralya’da erişilebilir” orada izlenebilir demektir. Bunlar farklı olabilir, çünkü bazı yayınlar yalnızca kendi ülkesinde çalışır.","Değiştir","Dil ekle","Dil ara","Bitti","Tarayıcı varsayılanlarını kullan","Ailemin kurmasına yardım et","Otomatik","Ayarlanmadı"],
fa:["گزارش مشکل","سایت رسمی","ذخیره","ذخیره شد","جزئیات","به‌تازگی بررسی شد","پیوند به‌تازگی بررسی شد","ممکن است محدودیت منطقه‌ای داشته باشد","در آخرین بررسی پاسخ نداد","به‌صورت خودکار بررسی نشد","هنوز بررسی نشده","اینجا پخش می‌شود","در سایت رسمی باز می‌شود","از","تنظیمات","زبان منو","زبان‌هایی که تماشا یا گوش می‌کنم","از کجا تماشا می‌کنم","«از استرالیا» یعنی شبکه مقرش آنجاست. «در استرالیا در دسترس» یعنی می‌توانید آنجا تماشایش کنید. این دو ممکن است متفاوت باشند چون برخی پخش‌ها فقط در کشور خودشان کار می‌کنند.","تغییر","افزودن زبان","جستجوی زبان","انجام شد","استفاده از پیش‌فرض مرورگر","کمک به خانواده‌ام برای تنظیم","خودکار","تنظیم نشده"],
ur:["مسئلے کی اطلاع دیں","سرکاری سائٹ","محفوظ کریں","محفوظ ہو گیا","تفصیل","حال ہی میں جانچا گیا","لنک حال ہی میں جانچا گیا","علاقائی پابندی ہو سکتی ہے","آخری جانچ میں جواب نہیں ملا","خودکار طور پر جانچا نہیں جا سکا","ابھی تک نہیں جانچا گیا","یہیں چلتا ہے","سرکاری سائٹ پر کھلتا ہے","ملک","ترتیبات","مینو کی زبان","وہ زبانیں جن میں میں دیکھتا/سنتا ہوں","میں کہاں سے دیکھ رہا ہوں","«آسٹریلیا سے» کا مطلب ہے کہ چینل وہاں قائم ہے۔ «آسٹریلیا میں دستیاب» کا مطلب ہے کہ آپ اسے وہاں دیکھ سکتے ہیں۔ یہ مختلف ہو سکتے ہیں کیونکہ کچھ سٹریمز صرف اپنے ملک میں چلتی ہیں۔","تبدیل کریں","زبان شامل کریں","زبانیں تلاش کریں","ہو گیا","براؤزر کی طے شدہ ترتیبات استعمال کریں","میرے خاندان کو ترتیب دینے میں مدد کریں","خودکار","طے نہیں"],
he:["דיווח על בעיה","האתר הרשמי","שמירה","נשמר","פרטים","נבדק לאחרונה","הקישור נבדק לאחרונה","ייתכנו הגבלות אזוריות","לא הגיב בבדיקה האחרונה","לא ניתן לבדוק אוטומטית","טרם נבדק","מתנגן כאן","נפתח באתר הרשמי","מ","הגדרות","שפת התפריט","שפות שאני צופה או מאזין בהן","מאיפה אני צופה","„מאוסטרליה” פירושו שהערוץ שם. „זמין באוסטרליה” פירושו שאפשר לצפות בו שם. אלה יכולים להיות שונים, כי חלק מהשידורים פועלים רק בארץ המקור.","שינוי","הוספת שפה","חיפוש שפות","סיום","שימוש בהגדרות הדפדפן","עזרה למשפחה שלי להגדיר","אוטומטי","לא הוגדר"],
id:["Laporkan masalah","Situs resmi","Simpan","Tersimpan","Detail","Baru diperiksa","Tautan baru diperiksa","Mungkin dibatasi wilayah","Tidak merespons saat diperiksa terakhir","Tidak bisa diperiksa otomatis","Belum diperiksa","Diputar di sini","Dibuka di situs resmi","Dari","Pengaturan","Bahasa menu","Bahasa yang saya tonton atau dengar","Saya menonton dari mana","“Dari Australia” berarti salurannya berbasis di sana. “Tersedia di Australia” berarti bisa ditonton di sana. Keduanya bisa berbeda, karena beberapa siaran hanya berfungsi di negara asalnya.","Ubah","Tambah bahasa","Cari bahasa","Selesai","Pakai pengaturan peramban","Bantu keluarga saya mengatur","Otomatis","Belum diatur"]
};
function t(k){var a=T[PL]||T.en,i=K.indexOf(k);return(a&&a[i])||T.en[i]||k}

/* ---------- status ---------- */
var SC={o:"ok",s:"lnk",r:"reg",d:"down",u:"unv",n:"none"};
function fmtDate(d){if(!d)return"";try{return new Date(d+"T12:00:00").toLocaleDateString(H.lang||undefined,{day:"numeric",month:"short"})}catch(e){return d}}
function rec(id){return S&&S.i&&S.i[id]}
function stLabel(id){var r=rec(id),st=r?r[0]:"n";var k=SC[st]||"none";var txt=t(k);if((st==="o"||st==="s")&&r[1])txt+=" "+fmtDate(r[1]);else if(st==="d"&&r[1])txt+=" ("+fmtDate(r[1])+")";return{st:st,txt:txt}}
function isDem(id){return!!(S&&S.dem&&S._dem&&S._dem[id])}
function isHid(id){return!!(S&&S.hid&&S._hid&&S._hid[id])}
function accessText(a){return{f:"Free, no sign-in known",g:"Free, but a free account or sign-in is needed",s:"Subscription",m:"Membership needed (for example a library card)",x:"Check the official site"}[a]||""}
function kindText(k){return{l:["Official link","Opens on the broadcaster's own site. We don't play it here."],e:["Authorised embed","Plays here through the official YouTube or Internet Archive player that the owner provides."],a:["Approved playback","A direct stream address on the broadcaster's own website or one they publish for listeners."],p:["Public stream","A stream address that is listed publicly. We could not confirm it with the broadcaster."]}[k]||["",""]}
function kindShort(k){return{l:"Official link",e:"Authorised embed",a:"Approved playback",p:"Public stream"}[k]||""}

/* ---------- viewing settings ---------- */
var SK="atvx_set";
function cfg(){return lsg(SK,{})||{}}
function setCfg(o){lss(SK,o)}
function browserLangs(){var L=(navigator.languages&&navigator.languages.length?navigator.languages:[navigator.language||"en"]);return L.map(function(x){return String(x).toLowerCase()})}
function brCl(){var out=[];browserLangs().forEach(function(l){var c=LCA[l.split("-")[0]]||l.split("-")[0];if(LBY[c]&&out.indexOf(c)<0)out.push(c)});return out.length?out:["en"]}
function brVc(){var L=browserLangs();for(var i=0;i<L.length;i++){var m=/-([a-z]{2})$/.exec(L[i]);if(m)return m[1].toUpperCase()}return""}
function curCl(){var c=cfg();return(c.cl&&c.cl.length)?c.cl:null}
function effCl(){return curCl()||brCl()}
function curVc(){var c=cfg();return c.vc!=null?c.vc:brVc()}
function uiLangs(){var out=[],seen={};$$('link[rel=alternate][hreflang]').forEach(function(l){var h=l.getAttribute("hreflang");if(h==="x-default")return;var c=h.toLowerCase().split("-")[0];if(c==="fil")c="tl";if(seen[c])return;seen[c]=1;var u;try{u=new URL(l.href,location.href).pathname}catch(e){return}out.push({c:c,path:u})});
 if(!out.length){"en zh es fr de ja ko ar vi hi it pt el tl ne ur fa tr th id ms nl pl ru uk sw bn he ro am az si hu cs sv sr hy bg da fi no sk hr ka lt".split(" ").forEach(function(c){out.push({c:c,path:c==="en"?"/":"/"+c+"/"})})}
 return out}
function cname(cc){try{if(window.Intl&&Intl.DisplayNames)return new Intl.DisplayNames([H.lang||"en"],{type:"region"}).of(cc)}catch(e){}return(W.ATV_CCNAMES||{})[cc]||cc}
function itemCountryName(it){return(W.ATV_CCNAMES&&W.ATV_CCNAMES[it.cc])||it.cc}
function langName(c){var x=LBY[c];return x?(x.e===x.n?x.n:x.e+" · "+x.n):c}
/* apply user choices to the app's own single "show first" preference too */
function syncApp(force){var c=curCl();try{if(c&&c.length){localStorage.setItem("atv_lang",JSON.stringify(c[0]))}else if(force){localStorage.setItem("atv_lang",JSON.stringify("auto"))}}catch(e){}}
function rerender(){try{$$(".grid").forEach(function(g){delete g.dataset.sorted});if(W.ATV_RENDER)W.ATV_RENDER()}catch(e){}summary()}

/* ---------- API used by the small hooks patched into app.js ---------- */
var API={
 grp:grp,
 cl:function(){return curCl()||[]},
 has:function(it){var c=curCl();if(!c||c.length<2)return false;var g=grp(it);return!!g&&c.indexOf(g)>=0},
 boost:function(it){var c=curCl();if(!c)return 0;var g=grp(it);return(g&&c.indexOf(g)>=0)?12:0},
 pen:function(id){if(!S)return 0;if(isHid(id)||isDem(id))return 100;var r=rec(id);return r&&r[0]==="d"?20:0},
 hid:function(id){return isHid(id)},
 broken:function(id){return isDem(id)},
 official:function(it){if(!it||!it.u)return false;try{W.open(it.u,"_blank","noopener")}catch(e){return false}return true},
 rec:function(id){var L=lsg("atvx_recent",[]);if(!Array.isArray(L))L=[];L=[id].concat(L.filter(function(x){return x!==id})).slice(0,12);lss("atvx_recent",L)},
 favlbl:function(b,on){var s=el("small","atvx-lbl",on?t("saved"):t("save"));b.appendChild(s);b.setAttribute("aria-label",(on?t("saved"):t("save"))+": "+((W.ATV_BY&&W.ATV_BY[b.dataset.fav]||{}).n||""))},
 card:function(it,html){
  var id=it.id,r=rec(id),broken=isDem(id)&&it.p;
  var k=(r&&r[3])||"",tags=[];
  var g=grp(it);if(it.c)tags.push(esc(it.c));if(g&&LBY[g])tags.push(esc(LBY[g].n));else if(it.l&&it.l!=="Unknown")tags.push(esc(it.l));
  tags.push(esc(t("from"))+" "+esc(itemCountryName(it)));
  var act=(it.p&&!broken)?'<span class="act in">▶ '+esc(t("plays"))+'</span>':'<span class="act out">↗ '+esc(t("opens"))+'</span>';
  var lbl='<span class="atvx-stl atvx-s-'+(r?r[0]:"n")+'" data-atvx-st="'+esc(id)+'">'+esc(stLabel(id).txt)+'</span>';
  var vcw=vcWarn(it);
  html=html.replace(/<span class="act (?:in|out)">[^<]*<\/span>/,act);
  html=html.replace("</span></button>",'<span class="atvx-tags" dir="auto">'+tags.join(" · ")+'</span>'+lbl+(vcw?'<span class="atvx-vc">'+esc(vcw)+'</span>':"")+"</span></button>");
  html=html.replace(/<b>([\s\S]*?)<\/b>/,"<b><bdi>$1</bdi></b>");
  html=html.replace(/ⓘ<\/a>/,'ⓘ<small class="atvx-lbl">'+esc(t("det"))+"</small></a>");
  var row='<div class="atvx-row">'+(it.u?'<a class="atvx-off" href="'+esc(it.u)+'" target="_blank" rel="noopener nofollow">'+esc(t("off"))+': '+esc(it.w||"")+' ↗</a>':"")+'<button type="button" class="atvx-rep" data-atvx-rep="'+esc(id)+'">⚑ '+esc(t("rep"))+'</button></div>';
  html=html.replace(/<article class="card"/,'<article class="card atvx-card"').replace(/<\/article>\s*$/,row+"</article>");
  return html}
};
W.ATVX=API;

function vcWarn(it){var vc=curVc();if(!vc||vc==="AU")return"";var au=(it.cc==="AU"&&(it.s==="fta"||/^(7plus|9Now|10|ABC iview|SBS On Demand)$/.test(it.w||"")));return au?"Australian services usually work only inside Australia.":""}

/* ---------- report a problem: prefill the standard feedback form ---------- */
function itemById(id){return(W.ATV_BY&&W.ATV_BY[id])||null}
function report(id){
 var it=itemById(id)||{},r=rec(id),pg=it.pg||(location.pathname),h1=$("main h1");
 var name=it.n||(h1&&h1.textContent.trim())||id;
 var lines=["Channel/station problem","Name: "+name,"ID: "+id,"Page: https://aussietv.app"+pg,"Last check: "+stLabel(id).txt,"Watching from: "+(curVc()||"not set"),"","What happened? (for example: no picture, no sound, says not available in my country, wrong name or language)",""];
 var btn=$("#fb-btn");
 if(btn){var f=$("#fb-form");if(f){f.elements.message.value=lines.join("\n");try{f.elements.type.value="problem"}catch(e){}}btn.click();setTimeout(function(){var m=f&&f.elements.message;if(m){m.focus();m.setSelectionRange(m.value.length,m.value.length)}},60)}
 else{var o=$("#fbopen");if(o)o.click();else location.href="/contact/"}
}
D.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest("[data-atvx-rep]");if(b){e.preventDefault();e.stopPropagation();report(b.getAttribute("data-atvx-rep"))}},true);

/* ---------- status fill + list/detail pages ---------- */
function fillStatus(){$$("[data-atvx-st]").forEach(function(n){var id=n.getAttribute("data-atvx-st"),l=stLabel(id);n.textContent=l.txt;n.className="atvx-stl atvx-s-"+l.st});
 if(S&&S.dem){S.dem.forEach(function(id){var it=itemById(id);if(!it||!it.p)return;$$('.atvx-card[data-id="'+id+'"] .act.in').forEach(function(n){n.className="act out";n.textContent="↗ "+t("opens")})});
  var pid=pageId();if(pid&&isDem(pid)){var it2=itemById(pid);if(it2&&it2.p){$$("main article.page .btn.p[data-play]").forEach(function(b){var n=el("p","atvx-warn","This stream has not responded for several nights, so in-page playback is paused. Please use the official site below.");b.replaceWith(n)});$$("main article.page .act.in").forEach(function(n){n.className="act out";n.textContent="↗ "+t("opens")})}}}}
var PGMAP=null;
function pgMap(){if(PGMAP&&W.ATV_ITEMS&&PGMAP.__n===W.ATV_ITEMS.length)return PGMAP;var m={};(W.ATV_ITEMS||[]).forEach(function(i){if(i.pg)m[i.pg]=i;if(i.wp)m[i.wp]=i});m.__n=(W.ATV_ITEMS||[]).length;PGMAP=m;return m}
function pageId(){var b=$("main [data-play]");if(b)return b.getAttribute("data-play");b=$("main [data-f]");if(b)return b.getAttribute("data-f");var it=pgMap()[location.pathname];return it?it.id:null}
function enhanceDetail(){
 var art=$("main article.page");if(!art||art.dataset.atvx)return;var id=pageId();if(!id)return;var it=itemById(id);if(!it)return;
 art.dataset.atvx="1";var h1=$("h1",art);var r=rec(id),k=(r&&r[3])||"",kt=kindText(k),a=r&&r[4];
 var box=el("div","atvx-detail");
 var st=stLabel(id);
 var rows=[["Last check",'<span class="atvx-stl atvx-s-'+st.st+'" data-atvx-st="'+esc(id)+'">'+esc(st.txt)+"</span>"],["How it plays",kt[0]?"<b>"+esc(kt[0])+"</b> – "+esc(kt[1]):""],["Cost",esc(accessText(a))],["Language",esc(LBY[grp(it)]?langName(grp(it)):(it.l||""))],["Category",esc(it.c||"")],["Based in",esc(itemCountryName(it))]];
 var vcw=vcWarn(it);if(vcw)rows.push(["Note",esc(vcw)]);
 box.innerHTML='<dl>'+rows.filter(function(x){return x[1]}).map(function(x){return"<div><dt>"+esc(x[0])+"</dt><dd>"+x[1]+"</dd></div>"}).join("")+"</dl>"+
  '<p class="atvx-acts"><button type="button" class="btn atvx-repb" data-atvx-rep="'+esc(id)+'">⚑ '+esc(t("rep"))+'</button> <a href="/trust/" class="atvx-more">How we check and label channels</a></p>';
 var anchor=h1&&h1.nextElementSibling;if(h1)h1.insertAdjacentElement("afterend",box);else art.insertBefore(box,art.firstChild);
 if(isDem(id)&&it.p){$$('.btn.p[data-play]',art).forEach(function(b){var n=el("p","atvx-warn","This stream has not responded for several nights, so in-page playback is paused. Please use the official site below.");b.replaceWith(n)});$$(".act.in",art).forEach(function(n){n.className="act out";n.textContent="↗ "+t("opens")})}
 var sm=$(".atv-small",art);if(sm&&/Stream source: official broadcaster website/.test(sm.textContent)){if(k==="p")sm.textContent="Stream source: a public stream address. We could not confirm it with the broadcaster. Aussie TV is independent and not affiliated with the broadcaster.";else if(k==="e")sm.textContent="Stream source: the official player (YouTube or Internet Archive) provided by the owner. Aussie TV is independent and not affiliated with the broadcaster."}
 $$(".catx-rep",art).forEach(function(n){n.style.display="none"});
}
function enhanceRows(){
 var map=pgMap();if(!map.__n)return;var rows=$$("main a.wl[href^='/channel/'],main a.wl[href^='/radio/'],main a.wl[href^='/movie/'],main a.wl[href^='/watch/']");
 rows.forEach(function(a){if(a.dataset.atvx)return;a.dataset.atvx="1";var it=map[a.getAttribute("href")];if(!it)return;var g=grp(it);var inner=a.querySelector("span:last-child")||a;if(a.querySelector(".ic")){inner=a.querySelectorAll("span")[1]||inner}
  var tg=[];if(it.c)tg.push(esc(it.c));if(g&&LBY[g])tg.push(esc(LBY[g].n));var s=el("span","atvx-tags");s.setAttribute("dir","auto");s.innerHTML=tg.join(" · ");var l=el("span","atvx-stl");l.setAttribute("data-atvx-st",it.id);l.textContent=stLabel(it.id).txt;inner.appendChild(s);inner.appendChild(l);a.dataset.atvxId=it.id});
 if(S&&S._hid){rows.forEach(function(a){var id=a.dataset.atvxId;if(id&&isHid(id)&&!(a.closest("article.page")&&a.closest(".ww")===null))a.hidden=true});
  $$("main .ww").forEach(function(c){var ra=[].slice.call(c.children).filter(function(a){return a.dataset&&a.dataset.atvxId&&isDem(a.dataset.atvxId)&&!a.hidden});ra.forEach(function(a){c.appendChild(a)})})}
}
/* ---------- saved + recently opened ---------- */
function miniList(ids,title,link){var items=ids.map(itemById).filter(Boolean);if(!items.length)return null;var d=el("div","atvx-mine");d.innerHTML='<h2 class="sec">'+title+(link?' <a href="'+link+'" class="atvx-all">All</a>':"")+'</h2><div class="atvx-chips">'+items.map(function(it){var pl=it.p&&!isDem(it.id);return(pl?'<button type="button" class="atvx-chip" data-play="'+esc(it.id)+'" dir="auto">▶ '+esc(it.n)+"</button>":'<a class="atvx-chip" href="'+esc(it.pg||it.u)+'" dir="auto">'+esc(it.n)+"</a>")}).join("")+"</div>";return d}
function enhanceMine(){
 var host=$("[data-sh='langfirst']")||$("[data-sh='fta']");if($("#atvx-mine")){$("#atvx-mine").remove()}
 if(!host)return;var wrap=el("div");wrap.id="atvx-mine";
 var sv=lsg("atv_later",[]);if(!Array.isArray(sv))sv=[];var rc=lsg("atvx_recent",[]);if(!Array.isArray(rc))rc=[];
 var a=miniList(sv.slice(0,10),"★ "+t("saved"),"/favourites/");var b=miniList(rc.slice(0,10),"🕘 Recently opened");
 if(a)wrap.appendChild(a);if(b)wrap.appendChild(b);if(wrap.children.length)host.parentNode.insertBefore(wrap,host)}
function enhanceFavPage(){var f=$("#favlist");if(!f||$("#atvx-recent"))return;var rc=lsg("atvx_recent",[]);if(!Array.isArray(rc)||!rc.length)return;var d=miniList(rc,"🕘 Recently opened");if(d){d.id="atvx-recent";f.parentNode.insertBefore(d,f.nextSibling)}}
function recordPage(){var id=pageId();if(id&&/^\/(channel|radio|movie|watch)\//.test(location.pathname))API.rec(id)}

/* ---------- settings sheet + language picker ---------- */
var SHEET=null;
function closeSheet(){if(SHEET){SHEET.remove();SHEET=null}var s=$("#atvx-scrim");if(s)s.remove();if(opener)try{opener.focus()}catch(e){}}
var opener=null;
function openSheet(from){
 if(SHEET){closeSheet();return}opener=from||null;
 var scrim=el("div","atvx-scrim");scrim.id="atvx-scrim";scrim.onclick=closeSheet;
 var s=el("div","atvx-sheet");s.setAttribute("role","dialog");s.setAttribute("aria-modal","true");s.setAttribute("aria-label",t("set"));SHEET=s;
 D.body.appendChild(scrim);D.body.appendChild(s);
 if(RTL[PL])s.setAttribute("dir","rtl");
 drawSheet();var f=$("button",s);if(f)f.focus();
}
function drawSheet(){
 var s=SHEET;if(!s)return;s.textContent="";
 var c=cfg(),cl=effCl(),vc=curVc(),ul=uiLangs();
 var cur=ul.filter(function(x){return x.c===PL})[0];
 var close=el("button","atvx-x","✕");close.type="button";close.setAttribute("aria-label",t("done"));close.onclick=closeSheet;s.appendChild(close);
 s.appendChild(el("h3","",t("set")));
 /* menu language */
 var b1=el("section","atvx-sec");b1.appendChild(el("h4","",t("ml")));
 var p1=el("p","atvx-cur");var mn=LBY[PL];p1.innerHTML="<b dir=auto>"+esc(mn?mn.e:PL)+"</b> "+(mn?"<span class=atvx-sm>("+esc(mn.n)+")</span> ":"")+(c.ui?"":"<span class=atvx-sm>· "+esc(t("auto"))+"</span>");b1.appendChild(p1);
 var bc=el("button","btn s",t("chg"));bc.type="button";bc.onclick=function(){pick({mode:"ui",title:t("ml"),list:ul.map(function(x){var l=LBY[x.c]||{e:x.c,n:x.c,a:[]};return{c:x.c,e:l.e,n:l.n,a:l.a,path:x.path}}),sel:[PL]})};b1.appendChild(bc);s.appendChild(b1);
 /* content languages */
 var b2=el("section","atvx-sec");b2.appendChild(el("h4","",t("cl")));
 var ch=el("p","atvx-chipsel");cl.forEach(function(x){var b=el("button","atvx-pill");b.type="button";b.setAttribute("dir","auto");b.textContent=(LBY[x]?LBY[x].e+" ("+LBY[x].n+")":x)+" ✕";b.setAttribute("aria-label",(LBY[x]?LBY[x].n:x)+" ✕");b.onclick=function(){var n=effCl().filter(function(y){return y!==x});var c2=cfg();c2.cl=n;setCfg(c2);syncApp(true);drawSheet();rerender()};ch.appendChild(b)});
 if(!c.cl||!c.cl.length)ch.appendChild(el("span","atvx-sm",t("auto")));b2.appendChild(ch);
 var ba=el("button","btn s","+ "+t("add"));ba.type="button";ba.onclick=function(){var counts={};(W.ATV_ITEMS||[]).forEach(function(i){var g=grp(i);if(g)counts[g]=(counts[g]||0)+1});
  var lst=LT.filter(function(x){return counts[x.c]||cl.indexOf(x.c)>=0}).map(function(x){return{c:x.c,e:x.e,n:x.n,a:x.a,count:counts[x.c]||0}}).sort(function(a,b){return b.count-a.count});
  pick({mode:"cl",title:t("cl"),list:lst,sel:cl.slice(),multi:true})};b2.appendChild(ba);s.appendChild(b2);
 /* viewing country */
 var b3=el("section","atvx-sec");b3.appendChild(el("h4","",t("vc")));
 var sel=el("select");sel.setAttribute("aria-label",t("vc"));var o0=el("option","",t("skip"));o0.value="";sel.appendChild(o0);
 var codes=Object.keys(W.ATV_CCNAMES||{}).filter(function(x){return x.length===2}),opts=codes.map(function(x){return[x,cname(x)]}).sort(function(a,b){return a[1].localeCompare(b[1])});
 opts.forEach(function(p){var o=el("option","",p[1]);o.value=p[0];if(p[0]===vc)o.selected=true;sel.appendChild(o)});
 sel.onchange=function(){var c2=cfg();c2.vc=sel.value;setCfg(c2);rerender()};b3.appendChild(sel);
 if(!c.vc&&c.vc!=="")b3.appendChild(el("p","atvx-sm",t("auto")+(vc?": "+cname(vc):"")));
 b3.appendChild(el("p","atvx-note",t("vcn")));s.appendChild(b3);
 /* actions */
 var act=el("div","atvx-sa");
 var fb=el("button","btn p","👪 "+t("fam"));fb.type="button";fb.onclick=function(){shareSetup(fb)};act.appendChild(fb);
 var rb=el("button","btn s",t("def"));rb.type="button";rb.onclick=function(){setCfg({});syncApp(true);drawSheet();rerender()};act.appendChild(rb);
 var db=el("button","btn s",t("done"));db.type="button";db.onclick=closeSheet;act.appendChild(db);s.appendChild(act);
 s.appendChild(el("p","atvx-sm atvx-share-msg"));
 var tl=el("p","atvx-sm");tl.innerHTML='<a href="/trust/">How we check and label channels</a>';s.appendChild(tl);
}
function matchLang(x,q){q=norm(q);if(!q)return true;var hay=[x.e,x.n,x.c].concat(x.a||[]).map(norm).join(" | ");return hay.indexOf(q)>=0||String(x.e||"").toLowerCase().indexOf(q.toLowerCase())>=0||String(x.n||"").toLowerCase().indexOf(q.toLowerCase())>=0}
function pick(o){
 var s=SHEET;if(!s)return;s.textContent="";var sel=(o.sel||[]).slice();
 var close=el("button","atvx-x","✕");close.type="button";close.setAttribute("aria-label",t("done"));close.onclick=function(){drawSheet()};s.appendChild(close);
 s.appendChild(el("h3","",o.title));
 var q=el("input");q.type="search";q.placeholder=t("srch");q.setAttribute("aria-label",t("srch"));q.autocomplete="off";q.className="atvx-q";s.appendChild(q);
 var ul=el("ul","atvx-pl");ul.setAttribute("role","listbox");s.appendChild(ul);
 function draw(){ul.textContent="";var n=0;o.list.forEach(function(x){if(!matchLang(x,q.value))return;n++;if(n>150)return;var li=el("li");var b=el("button","atvx-pi");b.type="button";var on=sel.indexOf(x.c)>=0;b.setAttribute("aria-pressed",o.multi?String(on):"false");
  b.setAttribute("role","option");b.setAttribute("aria-selected",String(on));
  var en=el("span","atvx-en",x.n);var nat=el("span","atvx-nat",x.e);nat.setAttribute("lang",x.c);nat.setAttribute("dir","auto");b.appendChild(nat);b.appendChild(en);if(x.count)b.appendChild(el("span","atvx-cnt",String(x.count)));if(o.multi)b.insertBefore(el("span","atvx-tick",on?"✓":""),nat);
  b.onclick=function(){
   if(o.mode==="ui"){var c=cfg();c.ui=x.c;setCfg(c);var tgt=x.path||"/";closeSheet();if(x.c!==PL)location.href=tgt;return}
   var i=sel.indexOf(x.c);if(i>=0)sel.splice(i,1);else sel.push(x.c);var c2=cfg();c2.cl=sel.slice();setCfg(c2);syncApp(true);draw();rerender()};
  li.appendChild(b);ul.appendChild(li)});if(!n)ul.appendChild(el("li","atvx-sm","—"))}
 q.oninput=draw;draw();
 var bd=el("button","btn p",t("done"));bd.type="button";bd.onclick=function(){drawSheet()};s.appendChild(bd);q.focus();
}
/* ---------- family share link ---------- */
function shareSetup(btn){
 var c=cfg(),u=new URL(location.origin+"/");var cl=effCl(),vc=curVc();
 var ui=uiLangs().filter(function(x){return x.c===PL})[0];
 u.searchParams.set("atvx","1");u.searchParams.set("ui",PL);u.searchParams.set("cl",cl.join(","));if(vc)u.searchParams.set("vc",vc);
 var url=u.toString(),msg=$(".atvx-share-msg",SHEET);
 var text="Aussie TV: free, legal TV and radio. Open this link to use the same languages and country on your device.";
 if(navigator.share){navigator.share({title:"Aussie TV",text:text,url:url}).catch(function(){})}
 else if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).then(function(){if(msg)msg.textContent="✓ Link copied. Paste it into a message to your family."},function(){prompt("Copy this link",url)})}
 else prompt("Copy this link",url);
}
function applySharedParams(){
 var p=new URLSearchParams(location.search);if(p.get("atvx")!=="1"||D.getElementById("atvx-shared"))return;
 var ui=(p.get("ui")||"").toLowerCase().slice(0,5),cl=(p.get("cl")||"").split(",").map(function(x){return x.trim().toLowerCase()}).filter(function(x){return LBY[x]}).slice(0,8),vc=(p.get("vc")||"").toUpperCase().slice(0,2);
 if(!/^[A-Z]{2}$/.test(vc))vc="";if(!(LBY[ui.split("-")[0]]))ui="";
 var b=el("div","atvx-shared");b.id="atvx-shared";b.setAttribute("role","dialog");b.setAttribute("aria-label","Shared settings");
 b.innerHTML="<p><b>Someone shared their Aussie TV settings with you.</b></p><p class=atvx-sm>"+(ui?esc(t("ml"))+": "+esc(langName(ui.split("-")[0]))+"<br>":"")+(cl.length?esc(t("cl"))+": "+esc(cl.map(function(x){return LBY[x].e}).join(", "))+"<br>":"")+(vc?esc(t("vc"))+": "+esc(cname(vc)):"")+"</p>";
 var go=el("button","btn p","Use these settings");go.type="button";var no=el("button","btn s","No thanks");no.type="button";
 function clean(){try{history.replaceState({},"",location.pathname)}catch(e){}b.remove()}
 go.onclick=function(){var c=cfg();if(cl.length)c.cl=cl;if(vc)c.vc=vc;var base=ui?ui.split("-")[0]:"";if(base)c.ui=base;setCfg(c);syncApp();clean();var tp=uiLangs().filter(function(x){return x.c===base})[0];if(base&&base!==PL&&tp&&location.pathname==="/"){location.href=tp.path;return}rerender();enhanceMine()};
 no.onclick=clean;var row=el("div","atvx-sa");row.appendChild(go);row.appendChild(no);b.appendChild(row);D.body.appendChild(b);
}
/* ---------- summary line on the home page + header button ---------- */
function summary(){
 var bar=$("#langbar");if(!bar)return;var n=$("#atvx-sum");if(!n){n=el("p","atvx-sum");n.id="atvx-sum";bar.appendChild(n)}
 var c=cfg(),cl=effCl(),vc=curVc();
 n.innerHTML="<span dir=auto>"+esc(t("cl"))+": <b>"+esc(cl.map(function(x){return LBY[x]?LBY[x].e:x}).join(", "))+"</b></span> · "+esc(t("vc"))+": <b>"+esc(vc?cname(vc):t("skip"))+"</b> ";
 var b=el("button","pill atvx-chg","⚙ "+t("chg"));b.type="button";b.onclick=function(){openSheet(b)};n.appendChild(b);
 var f=el("button","pill atvx-fam","👪 "+t("fam"));f.type="button";f.onclick=function(){openSheet(f)};n.appendChild(f);
}
function enhanceHome(){
 var bar=$("#langbar");if(!bar)return;
 $$("label.langlab",bar).forEach(function(l){var tx=l.firstChild&&l.firstChild.nodeType===3?l.firstChild.nodeValue.trim():"";if(tx==="Show first"){l.hidden=true}else if(tx==="Country"&&PL==="en"){l.firstChild.nodeValue="Channel is from "}});
 var st=$("#langstatus");if(st)st.hidden=true;
 summary();
}
function headerBtn(){var top=$(".top");if(!top||$("#atvx-setb"))return;var b=el("button","pill","⚙ "+t("set"));b.id="atvx-setb";b.type="button";b.setAttribute("aria-label",t("set"));b.onclick=function(){openSheet(b)};var f=$("#famb");if(f)top.insertBefore(b,f);else top.appendChild(b)}
/* ---------- noindex for filter/share URLs; rtl for content ---------- */
function robotsMeta(){if(/[?&](q|cc|lang|sec|ui|cl|vc|atvx|fam)=/.test(location.search)&&!$('meta[name=robots]')){var m=el("meta");m.name="robots";m.content="noindex,follow";D.head.appendChild(m)}}
function rtlPage(){if(RTL[PL]&&!H.getAttribute("dir"))H.setAttribute("dir","rtl")}
/* ---------- run ---------- */
var lastMain=null;
function enhance(){
 var m=$("#main");if(!m||m===lastMain)return;lastMain=m;
 [headerBtn,enhanceHome,enhanceDetail,enhanceRows,enhanceMine,enhanceFavPage,fillStatus,recordPage].forEach(function(f){try{f()}catch(e){try{console.error("atvx "+f.name+": "+e.message)}catch(_){}}});
}
function loadStatus(){
 var done=function(j){if(j&&j.i){S=j;S._hid={};S._dem={};(j.hid||[]).forEach(function(x){S._hid[x]=1});(j.dem||[]).forEach(function(x){S._dem[x]=1})}SREADY=true;lastMain=null;enhance();fillStatus();if(W.ATV_RENDER)try{W.ATV_RENDER()}catch(e){}};
 try{fetch("/assets/atv-status.json?d="+Math.floor(Date.now()/3600000)).then(function(r){return r.ok?r.json():null}).then(done,function(){done(null)})}catch(e){done(null)}
}
function boot(){robotsMeta();rtlPage();syncApp();enhance();applySharedParams();loadStatus();
 try{new MutationObserver(function(){var m=$("#main");if(m&&m!==lastMain){enhance();fillStatus()}}).observe(D.body,{childList:true})}catch(e){}
 D.addEventListener("keydown",function(e){if(e.key==="Escape"&&SHEET)closeSheet()});
}
if(D.readyState==="loading")D.addEventListener("DOMContentLoaded",boot);else boot();
W.addEventListener("load",function(){lastMain=null;try{enhance();fillStatus()}catch(e){}});
})();
/*atvf-20261216-start*/
/* aussietv fixes 20261216: /live-tv/ search filter */
(function(){
function init(){
 var q=document.getElementById("atvf-q");if(!q||q.dataset.on)return;q.dataset.on="1";
 var cnt=document.getElementById("atvf-count");
 var rows=[].slice.call(document.querySelectorAll("main .ww .wl"));
 function norm(s){return (s||"").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"")}
 function run(){
  var t=norm(q.value.trim()),words=t?t.split(/\s+/):[],n=0,vis=0;
  rows.forEach(function(a){
   var txt=norm(a.textContent+" "+(a.getAttribute("href")||"").replace(/[\/-]/g," "));
   var ok=words.every(function(w){return txt.indexOf(w)>=0});
   if(ok)a.removeAttribute("data-atvf-hide");else a.setAttribute("data-atvf-hide","1");
   a.style.display=ok?"":"none";
   if(ok&&!a.hidden)n++;
  });
  document.querySelectorAll(".atvf-chips a").forEach(function(a){var ok=!t||words.every(function(w){return norm(a.textContent).indexOf(w)>=0});a.style.display=ok?"":"none"});
  if(cnt)cnt.textContent=t?(n+" found"):"";
 }
 q.addEventListener("input",run);
}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();
try{new MutationObserver(init).observe(document.body,{childList:true,subtree:true})}catch(e){}
})();
/*atvf-20261216-end*/
/*atvx-meta-20261221-start*/
/* Keep meta descriptions within search-result length (110-160 chars) on generated pages. */
(function(){
 var MAX=160,MIN=110;
 function clamp(s){
  s=String(s||"").replace(/\s+/g," ").trim();
  if(s.length<=MAX)return s;
  var cut=s.slice(0,MAX),dot=cut.lastIndexOf(". ");
  if(dot>=MIN)return cut.slice(0,dot+1);
  var sp=cut.lastIndexOf(" ");
  if(sp>=MIN)cut=cut.slice(0,sp);
  return cut.replace(/[\s,.;:!?\-]+$/,"")+"…";
 }
 function run(){
  ['meta[name="description"]','meta[property="og:description"]','meta[name="twitter:description"]'].forEach(function(sel){
   var m=document.querySelector(sel);if(!m)return;var o=m.getAttribute("content"),v=clamp(o);if(v!==o)m.setAttribute("content",v);
  });
 }
 if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",run);else run();
})();
/*atvx-meta-20261221-end*/
/*atvv-20261223-start*/
/* Australian documentary & travel videos: the generated /plays-here/ and /free-movies/ pages
   are not in git, so load the lite video hub from here (it is also linked directly on the homepage).
   atv-videos.js checks the path itself and only runs on /, /plays-here/ and /free-movies/. */
(function(){try{var p=location.pathname;if(p!=="/"&&p!=="/plays-here/"&&p!=="/free-movies/")return;if(document.querySelector('script[src^="/assets/atv-videos.js"]'))return;var s=document.createElement("script");s.src="/assets/atv-videos.js?v=20261223a";s.defer=true;document.head.appendChild(s)}catch(e){}})();
/*atvv-20261223-end*/
