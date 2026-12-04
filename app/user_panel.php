<?php
// Učitava se samo kroz autentificirano sučelje nakon provjere dozvole.
echo '<section class="panel"><h2>Korisnički računi</h2><div class="table-wrap"><table><thead><tr><th>E-mail</th><th>Uloga</th><th>Promjena</th></tr></thead><tbody>';
foreach(query('SELECT u.id,u.email,r.role FROM users u JOIN user_roles r ON r.user_id=u.id WHERE u.company_id=? ORDER BY u.email',[$cid])->fetchAll() as $r){
 echo '<tr><td>'.e($r['email']).'</td><td>'.e(['owner'=>'Vlasnik','operator'=>'Operater','viewer'=>'Čitanje / knjigovođa','disabled'=>'Onemogućen'][$r['role']]).'</td><td>';
 if($r['role']!=='owner'){echo '<form method="post">';csrf();echo '<input type="hidden" name="action" value="user_role"><input type="hidden" name="target" value="'.e($r['id']).'"><select name="role">';foreach(['operator'=>'Operater','viewer'=>'Čitanje / knjigovođa','disabled'=>'Onemogućen'] as $key=>$label)echo '<option value="'.$key.'"'.($r['role']===$key?' selected':'').'>'.$label.'</option>';echo '</select><button>Spremi</button></form>';}
 echo '</td></tr>';
}
echo '</tbody></table></div></section><section class="panel narrow"><h2>Dodaj korisnika</h2><form method="post">';csrf();echo '<input type="hidden" name="action" value="user_create">';field('email','E-mail','','email',true);field('password','Početna lozinka (14–72 bajta)','','password',true);echo '<label>Uloga<select name="role"><option value="operator">Operater</option><option value="viewer">Čitanje / knjigovođa</option></select></label><button>Kreiraj korisnički račun</button></form></section>';
