<?php
namespace App\Services;
use DomainException;

class TempoFeeImportService
{
    private function normalize(string $s): string { return mb_strtolower(preg_replace('/\s+/u',' ',trim(\Normalizer::normalize($s)))); }
    private function money(string $s): int
    {
        if(!preg_match('/^[0-9.]+\s*(?:đ|₫|VND)?$/u',trim($s)))throw new DomainException('Số tiền nguồn không hợp lệ.');
        return PackageService::integer(preg_replace('/\D/','',$s),0,999999999999);
    }
    private function number(string $key): string
    {
        $db=db_connect();$seq=$db->query('SELECT next_value FROM document_sequences WHERE `key`=? FOR UPDATE',[$key])->getRow('next_value');
        if(!$seq)throw new \RuntimeException('Thiếu bộ cấp số '.$key);
        $db->table('document_sequences')->where('key',$key)->set('next_value','next_value+1',false)->update();
        return $key.str_pad((string)$seq,7,'0',STR_PAD_LEFT);
    }
    public function run(string $path,int $actor,bool $apply=false): array
    {
        $fh=fopen($path,'rb');if(!$fh)throw new DomainException('Không đọc được CSV học phí.');
        try{if(fread($fh,3)!=="\xEF\xBB\xBF")rewind($fh);$header=fgetcsv($fh,0,',','"','');if(!$header)throw new DomainException('CSV rỗng.');$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);$rows=[];while(($row=fgetcsv($fh,0,',','"',''))!==false){if($row===[null])continue;if(count($row)!==count($header))throw new DomainException('CSV có dòng thiếu cột.');$rows[]=array_combine($header,$row);}}finally{fclose($fh);}
        return (new PackageService())->transaction($actor,function()use($rows,$actor,$apply){
            $db=db_connect();$students=[];foreach($db->table('students')->where('deleted_at',null)->get()->getResultArray() as $s)$students[$this->normalize($s['full_name'])][]=$s;
            $result=['rows'=>count($rows),'matched'=>0,'due'=>0,'paid'=>0,'debt'=>0,'fully_paid'=>0,'existing'=>0,'created_invoices'=>0,'created_receipts'=>0,'items'=>[]];$seen=[];$now=gmdate('Y-m-d H:i:s');
            foreach($rows as $r){
                foreach(['Học Sinh','Loại Chu Kỳ','Chu Kỳ','Học Phí Chu Kỳ','Đã Đóng','Còn Nợ','Ngày Đóng'] as $column)if(!isset($r[$column]))throw new DomainException('Thiếu cột '.$column);
                $found=$students[$this->normalize($r['Học Sinh'])]??[];if(count($found)!==1)throw new DomainException('Không khớp duy nhất học sinh '.$r['Học Sinh']);$s=$found[0];
                if(!preg_match('/^(.*?)\s*\(([\d.]+)d\s*\/\s*(\d+) buoi\)$/u',$r['Loại Chu Kỳ'],$m))throw new DomainException('Không đọc được gói '.$r['Loại Chu Kỳ']);
                $cycle=PackageService::integer($r['Chu Kỳ'],1,10000);$key='tempo-fee:student:'.$s['id'].':cycle:'.$cycle;
                if(isset($seen[$s['id']]))throw new DomainException('Báo cáo có nhiều chu kỳ cho cùng học sinh, cần đối soát.');$seen[$s['id']]=true;
                $p=$db->table('student_packages')->where('student_id',$s['id'])->where('starts_on <=',date('Y-m-d'))->orderBy('starts_on','DESC')->orderBy('id','DESC')->get()->getRowArray();
                $due=$this->money($r['Học Phí Chu Kỳ']);$paid=$this->money($r['Đã Đóng']);$debt=$this->money($r['Còn Nợ']);
                if(!$p||$this->normalize($p['name'])!==$this->normalize($m[1])||(int)$p['price']!==$due||(int)$p['total_sessions']!==(int)$m[3]||$due-$paid!==$debt||$paid>$due)throw new DomainException('Gói hoặc tiền không khớp: '.$s['full_name']);
                $paidOn=$paid>0?PackageService::day($r['Ngày Đóng']):null;
                $json=json_encode($r,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$hash=hash('sha256',$json);$old=$db->table('tempo_fee_imports')->where('source_key',$key)->get()->getRowArray();
                $result['matched']++;$result['due']+=$due;$result['paid']+=$paid;$result['debt']+=$debt;if($paid===$due)$result['fully_paid']++;
                if($old){if($old['row_hash']!==$hash || (int)$old['student_package_id']!==(int)$p['id'])throw new DomainException('Dữ liệu Tempo đã nhập thay đổi, cần đối soát: '.$s['full_name']);$result['existing']++;continue;}
                // A report is a cumulative balance, not a list of individual payments. Stop on existing live receipts to avoid double-counting.
                $live=$db->query("SELECT id FROM cash_transactions t WHERE t.student_id=? AND t.kind='receipt' AND NOT EXISTS(SELECT 1 FROM cash_transactions x WHERE x.parent_receipt_id=t.id AND x.refund_type IN ('correction','cancellation')) LIMIT 1",[$s['id']])->getRowArray();
                if($live)throw new DomainException('Học sinh đã có phiếu thu trên web, cần đối soát tránh nhập trùng: '.$s['full_name']);
                $lines=$db->table('receivable_lines')->where('student_package_id',$p['id'])->get()->getResultArray();
                if(count($lines)>1)throw new DomainException('Có nhiều khoản thu cho gói '.$s['full_name']);
                $invoice=null;if($lines){$invoice=$db->table('receivables')->where('id',$lines[0]['receivable_id'])->get()->getRowArray();$lineCount=$db->table('receivable_lines')->where('receivable_id',$invoice['id'])->countAllResults();$adjustments=(int)($db->table('receivable_adjustments')->selectSum('delta')->where('receivable_id',$invoice['id'])->get()->getRow('delta')??0);$allocated=(int)($db->table('payment_allocations')->selectSum('amount_delta')->where('receivable_id',$invoice['id'])->get()->getRow('amount_delta')??0);if($invoice['state']!=='posted'||$invoice['deleted_at']!==null||(int)$invoice['student_id']!==(int)$s['id']||$lineCount!==1||(int)$lines[0]['amount']+$adjustments!==$due||$allocated!==0)throw new DomainException('Khoản phải thu đã thay đổi: '.$s['full_name']);}
                $result['items'][]=['student'=>$s['full_name'],'student_id'=>(int)$s['id'],'package_id'=>(int)$p['id'],'cycle'=>$cycle,'due'=>$due,'paid'=>$paid,'debt'=>$debt,'paid_on'=>$paidOn];
                if(!$apply)continue;
                $snapshot=['source'=>'Tempo Ghi học phí','source_key'=>$key,'source_cycle'=>$cycle,'source_row'=>$r,'package_id'=>(int)$p['id']];
                if(!$invoice){$db->table('receivables')->insert(['student_id'=>$s['id'],'document_no'=>$this->number('PTT'),'generation_key'=>'student-package:'.$p['id'],'due_on'=>date('Y-m-d'),'state'=>'posted','snapshot'=>json_encode($snapshot,JSON_UNESCAPED_UNICODE),'created_at'=>$now,'created_by'=>$actor,'posted_at'=>$now,'posted_by'=>$actor]);$invoice=['id'=>(int)$db->insertID()];$db->table('receivable_lines')->insert(['receivable_id'=>$invoice['id'],'student_package_id'=>$p['id'],'description'=>'Gói '.$p['name'].' · Chu kỳ '.$cycle.' (Tempo)','method'=>'package','quantity'=>1,'unit_price'=>$due,'amount'=>$due,'calculation_snapshot'=>json_encode($snapshot,JSON_UNESCAPED_UNICODE),'created_at'=>$now]);$result['created_invoices']++;}
                $receiptId=null;
                if($paid>0){$request=substr(hash('sha256',$key),0,32);$db->table('cash_transactions')->insert(['student_id'=>$s['id'],'receipt_no'=>$this->number('PT'),'kind'=>'receipt','amount'=>$paid,'method'=>'other','occurred_at'=>$paidOn.' 05:00:00','reference'=>'Tempo · Chu kỳ '.$cycle,'reason'=>'Số tiền đã đóng tổng hợp từ Tempo; nguồn không có từng lần nộp và hình thức thanh toán. Ngày theo cột Ngày Đóng.','receipt_snapshot'=>json_encode($snapshot,JSON_UNESCAPED_UNICODE),'request_key'=>$request,'created_at'=>$now,'created_by'=>$actor]);$receiptId=(int)$db->insertID();$db->table('payment_allocations')->insert(['receipt_id'=>$receiptId,'receivable_id'=>$invoice['id'],'amount_delta'=>$paid,'allocation_key'=>$key,'reason'=>'Đối soát số dư học phí Tempo đúng gói và học sinh','created_at'=>$now,'created_by'=>$actor]);$result['created_receipts']++;}
                $db->table('tempo_fee_imports')->insert(['source_key'=>$key,'row_hash'=>$hash,'source_payload'=>$json,'student_package_id'=>$p['id'],'receivable_id'=>$invoice['id'],'receipt_id'=>$receiptId,'created_at'=>$now,'created_by'=>$actor]);
            }
            if($apply && $result['existing']<$result['matched'])(new AuditService())->record($actor,'tempo.fees.imported','tempo_fee_imports',null,null,$result,'Nhập số dư thu học phí chu kỳ hiện tại từ CSV Tempo; không thay đổi số buổi hay đăng ký gói.');
            return $result;
        });
    }
}
