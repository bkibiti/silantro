{{-- Original wording of the house contract, used by ContractTemplate::original(). Admins edit their copy under Masters > Contract Templates; {placeholders} are listed in ContractTemplate::PLACEHOLDERS. --}}
<p class="contract-number">Na. {contract_number} | {house_name}</p>

<p>Mkataba huu umefanyika leo <strong>{day}</strong> mwezi wa <strong>{month}</strong> {year} baina ya <strong><u>Beatus K. Kibiti</u></strong> wa <strong><u>Muungano - Goba, Dar es Salaam</u></strong> ambaye katika mkataba huu atajulikana kama <strong>MPANGISHAJI</strong> kwa upande mmoja, na <strong>{tenant_name}</strong> wa _____________________________________________ ambaye katika mkataba huu atajulikana kama <strong>MPANGAJI</strong> kwa upande mwingine.</p>

<p class="heading">KWAMBA</p>
<ul>
    <li>Mpangishaji ni msimamizi na mmiliki wa nyumba zilizopo Silantro katika mtaa wa Muungano, Goba, Manispaa ya Ubungo.</li>
    <li>Mpangaji ni m-Tanzania/siyo m-Tanzania (____________________) na anafanya shughuli za _______________________________ kwa ajili kipato chake rasmi cha kila siku.</li>
</ul>

<p class="heading">MAKUBALIANO HAYA YANASHUHUDIA YAFUATAYO</p>
<ol>
    <li>KWAMBA, nyumba hiyo inapangishwa kihalali na msimamizi tajwa.</li>
    <li>KWAMBA, mpangishaji ana mamlaka kamili juu ya maamuzi ya nyumba husika.</li>
    <li>KWAMBA, Mpangishaji anawajibika kumpa funguo ya nyumba Mpangaji mara baada ya Mpangaji kulipia walau kodi ya miezi sita ya nyumba husika.</li>
    <li>KWAMBA, nyumba inapangishwa kwa gharama ya Shilingi <strong>{monthly_rent}</strong> tu kwa mwezi kwa mkataba wa miezi <strong>{months}</strong>.</li>
    <li>KWAMBA, Mpangaji amelipa kiasi cha <strong>{total_paid}</strong> tu, Ambacho kimegawanyika kama ifuatavyo
        <ol type="a">
            <li>Usafi {cleaning_rate} kwa Mwezi, kwa miezi <strong>{months}</strong>. Jumla <strong>{cleaning_total}</strong></li>
            <li>Maji {water_rate} kwa mwezi, kwa miezi <strong>{months}</strong>. Jumla <strong>{water_total}</strong>. Units za mwanzo ________</li>
            <li>Kodi ya nyumba kwa miezi <strong>{months}</strong>. Jumla <strong>{rent_total}</strong></li>
        </ol>
        Kiasi hiki kitafanya awe mpagaji halali kuanzia tarehe <strong>{start_date}</strong> mpaka <strong>{end_date}</strong>.
    </li>
    <li>KWAMBA, Mpangaji anapoingia mwezi wa mwisho wa mkataba, anatakiwa awe amethibitisha kuendelea na mkataba mpya kwa kulipa kodi ya miezi inayofuata.akishindwa kulipa gharama za upangaji kwa awamu inayofuata atapoteza haki ya kuwa mpangaji wa nyumba husika mara tu baada ya miezi <strong>{months}</strong> kumalizika</li>
    <li>KWAMBA, Mpangaji atatumia nyumba aliyopanga kwa shughuli ya makazi yake tuu na sio biashara.</li>
    <li>KWAMBA, Mpangaji atahakikisha usafi na kutofanya uharibifu wowote wa jengo kipindi chote cha mkataba. Kuongeza chochote katika jengo ni lazima Mpangishaji atoe idhini la sivyo gharama za kuondoa na marekebisho vitagharamiwa na Mpangaji.</li>
    <li>KWAMBA, Mpangaji atawajibika kulipia bili ya <strong>Maji</strong> na <strong>Usafi</strong> wa mazingira kila mwezi. Pesa ya maji iliyolipwa ni ya utangulizi, kiwango halisi kitajulikana baada ya kusoma mita.</li>
    <li>KWAMBA, Mkataba huu una nguvu ya Kisheria na kwamba unazibana pande zote zinazo husika katika makubaliano haya. Upande wowote utakao husika kuvunja makubaliano katika mkataba huu utachukuliwa hatua stahiki za kisheria na upande ule utakao kuwa umeathirka.</li>
    <li>KWAMBA, Pesa ya kodi haita rudishwa endapo mpangaji atavunja mkataba kabla ya muda kuisha.</li>
</ol>

@include('contracts._pdf_signatures')
