<?php
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB; use Carbon\Carbon;
use App\Models\{Agency,Agent,AgentTransaction,AttendanceRecord,AttendanceSetting,AuditLog,BmetEntry,Clearance,Delivery,DoubleMofa,EmbassyList,EmbassyListItem,Employee,ErpSetting,Expense,ExpenseHead,ExtensionToken,GeneratedDocument,Holiday,HrOtherInfo,HrProfile,Invoice,InvoiceItem,LeaveRequest,LeaveType,ManpowerCompletion,Medical,MofaApplication,MofaEntry,Notice,Passport,PaymentReceipt,PaymentVoucher,PaymentVoucherItem,Plan,Setting,Shift,SmartNote,Stamping,Subscription,User,Visa,VisaStamping};
Illuminate\Database\Eloquent\Model::unguard();
$today=Carbon::parse('2026-12-22');
$ag=Agency::where('slug','al-noor-recruitment-demo')->first();
$ag->forceFill(['name'=>'Demo Overseas Ltd.','owner_name'=>'Demo Owner','rl_number'=>'0000','license_number'=>'LIC-DEMO-001','address'=>'Demo Road, Dhaka-1000','phone'=>'01700000000','email'=>'info@demo.test','status'=>'active','license_expiry_date'=>'2027-12-31'])->save();
$a=$ag->id;
$u=User::whereIn('email',['admin@alnoor-demo.sa','admin@demo.test'])->first(); $u->forceFill(['name'=>'Demo Admin','email'=>'admin@demo.test'])->save();
$plan=Plan::orderByDesc('price')->first();
$plan->forceFill(['name'=>'Premium'])->save();
DB::table('subscriptions')->where('agency_id',$a)->update(['plan_id'=>$plan->id,'start_date'=>'2026-07-01','end_date'=>'2027-06-30','status'=>'active']);
$fill=function($model,$data){ $t=(new $model)->getTable(); $cols=Illuminate\Support\Facades\Schema::getColumnListing($t); return $model::create(array_intersect_key($data,array_flip($cols))); };
foreach(['embassy_list_items','embassy_lists','mofa_applications','attendance_records'] as $t) DB::table($t)->where('agency_id',$a)->delete();
App\Models\HrProfile::where('agency_id',$a)->forceDelete();
App\Models\Agent::where('agency_id',$a)->delete();
$agents=[];
foreach(['Karim Travels','Rahman Enterprise','Sylhet Agency','Mitali Overseas'] as $i=>$n)
  $agents[]=Agent::create(['agency_id'=>$a,'name'=>$n,'phone'=>'0170000000'.$i,'address'=>'Dhaka','status'=>'active','opening_balance'=>0]);
$names=['RAHIM UDDIN','KAMAL HOSSAIN','SUMON MIA','JAHID HASAN','NASIR AHMED','FARUK ISLAM','RUBEL SHEIKH','SOHEL RANA','MIZANUR RAHMAN','ARIFUL HAQUE','SHAKIL AHMED','DELWAR HOSSAIN','IMRAN KABIR','TARIQ AZIZ'];
$ar=['رحيم الدين','كمال حسين','سومون ميا','جاهد حسن','ناصر أحمد','فاروق إسلام','روبل شيخ','سهيل رانا','ميزان الرحمن','عارف الحق','شاكيل أحمد','ديلوار حسين','عمران كبير','طارق عزيز'];
$prof=[['Driver','سائق'],['Cleaner','عامل نظافة'],['Electrician','كهربائي'],['Cook','طباخ'],['Farm worker','عامل زراعي']];
$sp=['مؤسسة النخيل للمقاولات','شركة الواحة التجارية','مؤسسة الفجر للخدمات'];
$hrs=[];
foreach($names as $i=>$n){
  [$pe,$pa]=$prof[$i%5];
  $h=$fill(HrProfile::class,['agency_id'=>$a,'agent_id'=>$agents[$i%4]->id,'file_number'=>'F-'.(1001+$i),'full_name_en'=>'MD '.$n,'full_name_ar'=>'محمد '.$ar[$i],'father_name'=>'ABDUL '.explode(' ',$n)[0],'mother_name'=>'AMENA BEGUM','place_of_birth'=>'DHAKA','nationality'=>'Bangladeshi','previous_nationality'=>'Bangladeshi','date_of_birth'=>Carbon::parse('1990-03-15')->addMonths($i*7),'gender'=>'male','religion'=>'Muslim','marital_status'=>'married','occupation'=>$pe,'phone'=>'01700000'.sprintf('%03d',$i),'status'=>'active','mofa_new'=>'E90000'.sprintf('%04d',$i+1),'created_by'=>$u->id]);
  $pp='A0000'.sprintf('%04d',$i+1);
  $cols=fn($m,$d)=>array_intersect_key($d,array_flip(Illuminate\Support\Facades\Schema::getColumnListing($m->getTable())));
  $h->passport()->create($cols(new Passport,['passport_number'=>$pp,'passport_type'=>'regular','issue_date'=>'2024-02-10','expiry_date'=>'2034-02-09','place_of_issue'=>'DHAKA','issuing_country'=>'Bangladesh','agency_id'=>$a]));
  $h->visa()->create($cols(new Visa,['visa_number'=>'13000000'.sprintf('%02d',$i+1),'sponsor_id'=>'70000000'.sprintf('%02d',$i+1),'sponsor_name'=>$sp[$i%3],'sponsor_name_ar'=>$sp[$i%3],'profession_en'=>$pe,'profession_ar'=>$pa,'issue_date'=>'2026-11-02','expiry_date'=>'2027-01-31','visa_type'=>'work','agency_id'=>$a]));
  $hrs[]=[$h,$pp,$i];
}
foreach($hrs as [$h,$pp,$i]){
  $base=['agency_id'=>$a,'hr_profile_id'=>$h->id,'full_name'=>$h->full_name_en,'father_name'=>$h->father_name,'mother_name'=>$h->mother_name,'date_of_birth'=>$h->date_of_birth,'passport_no'=>$pp,'created_by'=>$u->id,'reference'=>$agents[$i%4]->name,'reference_name'=>$agents[$i%4]->name];
  $d=$today->copy()->subDays($i*2);
  if($i<10) $fill(Medical::class,$base+['medical_center_name'=>'Demo Medical Center','country'=>'Saudi Arabia','medical_code'=>'SA-26-'.(100+$i),'medical_issue_date'=>$d,'medical_expire_date'=>$d->copy()->addMonths(3),'medical_status'=>$i%4==3?'pending':'fit','age'=>30]);
  $m=$fill(MofaEntry::class,$base+['mofa_date'=>$d,'mofa_number'=>$h->mofa_new,'visa_serial'=>'13000000'.sprintf('%02d',$i+1),'id_number'=>'70000000'.sprintf('%02d',$i+1),'issue_date'=>'2024-02-10','expiry_date'=>'2034-02-09']);
  try{ app(App\Services\MofaSyncService::class)->created($m);}catch(\Throwable $e){echo $e->getMessage(),"\n";}
}
DB::table('deliveries')->where('agency_id',$a)->update(['total_amount'=>45000,'amount'=>45000]);
foreach(App\Models\Delivery::where('agency_id',$a)->get() as $i=>$d) app(App\Services\ErpPaymentService::class)->receivePayment($d,$i%3?30000:45000,null,$u->id);
App\Models\VisaStamping::where('agency_id',$a)->whereRaw('id%3!=0')->update(['status'=>'stamped']);
$heads=[];
foreach(['Enjaz Dollar','Office Rent','Utility Bill','Staff Salary'] as $i=>$n) $heads[]=ExpenseHead::firstOrCreate(['agency_id'=>$a,'name'=>$n],['code'=>'H'.$i,'is_active'=>true,'is_system'=>false,'sort_order'=>$i]);
foreach([[12850,0,100,'Card'],[35000,1,null,'Bank'],[4200,2,null,'Cash'],[60000,3,null,'Bank'],[25700,0,200,'Bank'],[2500,2,null,'Cash']] as $i=>[$amt,$h,$usd,$via])
  $fill(Expense::class,['agency_id'=>$a,'expense_date'=>$today->copy()->subDays($i*3),'category'=>$heads[$h]->name,'expense_head_id'=>$heads[$h]->id,'amount'=>$amt,'usd_amount'=>$usd,'paid_via'=>$via,'note'=>$heads[$h]->name,'created_by'=>$u->id]);
foreach($agents as $i=>$ag2){ $fill(AgentTransaction::class,['agency_id'=>$a,'agent_id'=>$ag2->id,'txn_date'=>$today->copy()->subDays(9),'type'=>'debit','amount'=>45000+$i*7000,'note'=>'Processing fee','recorded_by'=>$u->id]); $fill(AgentTransaction::class,['agency_id'=>$a,'agent_id'=>$ag2->id,'txn_date'=>$today->copy()->subDays(3),'type'=>'credit','amount'=>3000+$i*500,'note'=>'Payment received','recorded_by'=>$u->id]); }
for($k=1;$k<=3;$k++){
  $inv=$fill(Invoice::class,['agency_id'=>$a,'invoice_number'=>"INV-$a-2026-000$k",'number_year'=>2026,'number_seq'=>$k,'invoice_date'=>$today->copy()->subDays(3-$k),'agent_id'=>$agents[$k]->id,'bill_to_name'=>$agents[$k]->name,'bill_to_phone'=>'01700000000','bill_to_address'=>'Dhaka','status'=>$k==1?'paid':'pending','currency'=>'BDT','subtotal'=>27000,'total_amount'=>27000,'tax_amount'=>0,'discount_amount'=>0,'created_by'=>$u->id]);
  foreach([0,1] as $j) $fill(InvoiceItem::class,['invoice_id'=>$inv->id,'hr_profile_id'=>$hrs[$k*2+$j][0]->id,'passenger_name'=>$hrs[$k*2+$j][0]->full_name_en,'passport_no'=>$hrs[$k*2+$j][1],'processing_fee'=>13500,'mofa_fee'=>0,'total_amount'=>13500,'paid_amount'=>0,'due_amount'=>13500]);
  $v=$fill(PaymentVoucher::class,['agency_id'=>$a,'voucher_number'=>"PV-$a-2026-000$k",'number_year'=>2026,'number_seq'=>$k,'voucher_date'=>$today,'payee_type'=>'supplier','payee_name'=>'Demo Medical Center','payee_phone'=>'01700000000','payment_method'=>'cash','description'=>'Medical service fee','subtotal'=>8500,'total_amount'=>8500,'tax_amount'=>0,'discount_amount'=>0,'status'=>'approved','created_by'=>$u->id,'expense_head_id'=>$heads[2]->id]);
  $fill(PaymentVoucherItem::class,['payment_voucher_id'=>$v->id,'description'=>'Medical service fee','quantity'=>1,'unit_price'=>8500,'amount'=>8500,'sort_order'=>0]);
}
// embassy lists
foreach([1=>[5,'2026-12-07'],2=>[6,'2026-12-14'],3=>[8,'2026-12-21']] as $k=>[$n,$date]){
  $l=EmbassyList::create(['agency_id'=>$a,'list_no'=>"EL-2026-000$k",'list_date'=>$date,'status'=>'printed','total_new'=>$n,'total_restamping'=>0,'total_cancellation'=>0,'total_items'=>$n,'created_by'=>$u->id]);
  for($j=0;$j<$n;$j++){ [$h,$pp,$i]=$hrs[$j]; [$pe,$pa]=$prof[$i%5];
    $fill(EmbassyListItem::class,['embassy_list_id'=>$l->id,'agency_id'=>$a,'hr_profile_id'=>$h->id,'agent_id'=>$h->agent_id,'category'=>'new','serial_no'=>$j+1,'sort_order'=>$j+1,'snapshot_agent_name'=>$agents[$i%4]->name,'snapshot_candidate_name'=>$h->full_name_en,'snapshot_candidate_name_ar'=>$h->full_name_ar,'snapshot_passport_no'=>$pp,'snapshot_visa_no'=>'13000000'.sprintf('%02d',$i+1),'snapshot_profession_en'=>$pe,'snapshot_profession_ar'=>$pa,'snapshot_sponsor_name'=>$sp[$i%3],'snapshot_sponsor_name_ar'=>$sp[$i%3],'snapshot_sponsor_id'=>'70000000'.sprintf('%02d',$i+1),'snapshot_nationality'=>'Bangladeshi']);
  }
}
// attendance
$s=$fill(Shift::class,['agency_id'=>$a,'name'=>'General Shift','start_time'=>'09:00','end_time'=>'18:00','is_default'=>true]);
App\Models\AttendanceSetting::updateOrCreate(['agency_id'=>$a],['office_start'=>'09:00','office_end'=>'18:00','grace_minutes'=>10,'timezone'=>'Asia/Dhaka','weekend_days'=>[5]]);
foreach([['Demo Admin','Manager',$u->id],['Nadia Akter','Accountant',null],['Rakib Hasan','Visa Officer',null],['Salma Khatun','Front Desk',null],['Tanvir Alam','Office Executive',null],['Jamil Uddin','Runner',null]] as $i=>[$n,$des,$uid]){
  $e=$fill(Employee::class,['agency_id'=>$a,'user_id'=>$uid,'shift_id'=>$s->id,'name'=>$n,'designation'=>$des,'phone'=>'0170000001'.$i,'join_date'=>'2026-01-01','status'=>'active','created_by'=>$u->id]);
  for($d=6;$d>=0;$d--){ $day=$today->copy()->subDays($d); if($day->dayOfWeek==5) continue; if($d==0&&$i==0) continue;
    $st=($i==3&&$d%3==0)?'late':(($i==5&&$d==0)?'on_leave':'present');
    $fill(AttendanceRecord::class,['agency_id'=>$a,'employee_id'=>$e->id,'shift_id'=>$s->id,'work_date'=>$day->toDateString(),'check_in_at'=>$st=='on_leave'?null:$day->copy()->setTime(9,$st=='late'?27:2),'check_out_at'=>($d==0||$st=='on_leave')?null:$day->copy()->setTime(18,4),'status'=>$st,'late_minutes'=>$st=='late'?27:0,'overtime_minutes'=>0,'worked_minutes'=>$d==0?0:540,'source'=>'web','created_by'=>$u->id]);
  }
}
// MOFA application with a drawn avatar (no real person)
$im=imagecreatetruecolor(300,375); imageantialias($im,true);
$c=fn($r,$g,$b)=>imagecolorallocate($im,$r,$g,$b);
imagefill($im,0,0,$c(232,240,252));
imagefilledellipse($im,150,385,250,230,$c(45,70,130));
imagefilledpolygon($im,[118,270,182,270,150,330],$c(255,255,255));
imagefilledrectangle($im,128,215,172,280,$c(214,160,120));
imagefilledellipse($im,150,160,140,170,$c(224,172,132));
imagefilledarc($im,150,135,150,140,180,360,$c(35,28,28),IMG_ARC_PIE);
foreach([122,178] as $x) imagefilledellipse($im,$x,162,14,10,$c(40,30,30));
imagearc($im,150,198,50,30,20,160,$c(150,80,70));
imagejpeg($im,'avatar.jpg',92);
$path=app(App\Services\MofaPhotoService::class)->store($a,'data:image/jpeg;base64,'.base64_encode(file_get_contents('avatar.jpg')));
$h=$hrs[0][0];
$ma=$fill(App\Models\MofaApplication::class,['agency_id'=>$a,'application_no'=>$h->mofa_new,'application_date'=>$today,'saudi_mission'=>'Dhaka','visa_type'=>'Work','entries'=>'Single','sponsor_name'=>$sp[0],'arabic_name'=>$h->full_name_ar,'name'=>$h->full_name_en,'passport_no'=>'A00000001','passport_type'=>'Normal','passport_expiry'=>'2034-02-09','date_of_birth'=>$h->date_of_birth,'place_of_birth'=>'DHAKA','nationality'=>'Bangladeshi','gender'=>'Male','occupation'=>'Driver','purpose'=>'Work','visa_no'=>'1300000001','sponsor_id'=>'7000000001','photo_path'=>$path,'source'=>'enjaz','status'=>'ready','hr_profile_id'=>$h->id,'created_by'=>$u->id]);
echo "ok hr={$h->id} mofa={$ma->id} el=",EmbassyList::max('id')," inv=",Invoice::max('id')," pv=",PaymentVoucher::max('id'),"\n";
DB::update("update attendance_records set work_date=substr(work_date,1,10)");
$base=['agency_id'=>$a,'full_name'=>'MD SABBIR ALAM','father_name'=>'ABDUL ALAM','mother_name'=>'RAHIMA BEGUM','date_of_birth'=>'1996-05-20','passport_no'=>'A00000099','created_by'=>$u->id,'reference'=>'Karim Travels','reference_name'=>'Karim Travels'];
$fill(Medical::class,$base+['medical_center_name'=>'Demo Medical Center','country'=>'Saudi Arabia','medical_issue_date'=>'2026-12-10','medical_expire_date'=>'2027-03-10','medical_status'=>'fit','age'=>30,'mobile_no'=>'01700000099']);
$m=$fill(MofaEntry::class,$base+['mofa_date'=>'2026-12-18','mofa_number'=>'E900000099','visa_serial'=>'1300000099','id_number'=>'7000000099','issue_date'=>'2025-03-01','expiry_date'=>'2035-02-28']);
app(App\Services\MofaSyncService::class)->created($m);
App\Models\BmetEntry::where('passport_no','A00000099')->update(['id_number'=>'7000000099']);
