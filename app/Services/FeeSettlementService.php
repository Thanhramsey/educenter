<?php
namespace App\Services;
use DomainException;
class FeeSettlementService
{
    public function number(string $key): string
    {
        $db=db_connect();$n=$db->query('SELECT next_value FROM document_sequences WHERE `key`=? FOR UPDATE',[$key])->getRow('next_value');
        if(!$n)throw new \RuntimeException('Thiếu bộ cấp số chứng từ.');
        $db->table('document_sequences')->where('key',$key)->set('next_value','next_value+1',false)->update();return $key.str_pad((string)$n,7,'0',STR_PAD_LEFT);
    }
    public function invoice(array $p,bool $create=false,int $actor=0): array
    {
        $db=db_connect();$lines=$db->table('receivable_lines')->where('student_package_id',$p['id'])->get()->getResultArray();
        if(!$lines){
            if(!$create)return ['id'=>null,'total'=>(int)$p['price'],'allocated'=>0,'debt'=>(int)$p['price']];
            $now=gmdate('Y-m-d H:i:s');$db->table('receivables')->insert(['student_id'=>$p['student_id'],'document_no'=>$this->number('PTT'),'generation_key'=>'student-package:'.$p['id'],'due_on'=>date('Y-m-d'),'state'=>'posted','snapshot'=>json_encode(['package_id'=>$p['id'],'price'=>$p['price']]),'created_at'=>$now,'created_by'=>$actor,'posted_at'=>$now,'posted_by'=>$actor]);$id=(int)$db->insertID();
            $db->table('receivable_lines')->insert(['receivable_id'=>$id,'student_package_id'=>$p['id'],'description'=>'Học phí '.$p['name'],'method'=>'package','quantity'=>1,'unit_price'=>$p['price'],'amount'=>$p['price'],'calculation_snapshot'=>'{}','created_at'=>$now]);$lines=[['receivable_id'=>$id]];
        }
        if(count($lines)!==1)throw new DomainException('Gói có nhiều dòng khoản thu, cần đối soát riêng.');
        $id=(int)$lines[0]['receivable_id'];$r=$db->table('receivables')->where('id',$id)->get()->getRowArray();
        if(!$r || $r['state']!=='posted' || $r['deleted_at'] || (int)$r['student_id']!==(int)$p['student_id'] || $db->table('receivable_lines')->where('receivable_id',$id)->countAllResults()!==1)throw new DomainException('Khoản phải thu không còn khả dụng.');
        $total=(int)$db->table('receivable_lines')->selectSum('amount')->where('receivable_id',$id)->get()->getRow('amount')+(int)($db->table('receivable_adjustments')->selectSum('delta')->where('receivable_id',$id)->get()->getRow('delta')??0);
        $allocated=(int)($db->table('payment_allocations')->selectSum('amount_delta')->where('receivable_id',$id)->get()->getRow('amount_delta')??0);
        if($total<0||$allocated<0||$allocated>$total)throw new DomainException('Sổ học phí không cân đối, cần đối soát.');return ['id'=>$id,'total'=>$total,'allocated'=>$allocated,'debt'=>$total-$allocated,'due_on'=>$r['due_on']];
    }
    public function creditRows(int $student): array
    {
        $rows=db_connect()->query("SELECT t.*,COALESCE(p.allocated,0) allocated,COALESCE(f.refunded,0) refunded FROM cash_transactions t LEFT JOIN(SELECT receipt_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receipt_id)p ON p.receipt_id=t.id LEFT JOIN(SELECT parent_receipt_id,SUM(amount) refunded FROM cash_transactions WHERE kind='refund' GROUP BY parent_receipt_id)f ON f.parent_receipt_id=t.id WHERE t.student_id=? AND t.kind='receipt' ORDER BY t.occurred_at,t.id",[$student])->getResultArray();
        foreach($rows as &$r){$r['credit']=(int)$r['amount']-(int)$r['allocated']-(int)$r['refunded'];if($r['credit']<0)throw new DomainException('Số dư phiếu thu âm.');}unset($r);return $rows;
    }
    public function credit(int $student): int {return array_sum(array_column($this->creditRows($student),'credit'));}
    private function allocate(int $receipt,int $invoice,int $amount,string $key,string $reason,int $actor,?int $reverse=null): void
    {
        db_connect()->table('payment_allocations')->insert(['receipt_id'=>$receipt,'receivable_id'=>$invoice,'amount_delta'=>$amount,'allocation_key'=>$key,'reason'=>$reason,'reverses_allocation_id'=>$reverse,'created_at'=>gmdate('Y-m-d H:i:s'),'created_by'=>$actor]);
    }
    public function release(int $invoice,?int $receipt,int $amount,string $key,string $reason,int $actor): void
    {
        if($amount<=0)return;$db=db_connect();$query=$db->table('payment_allocations a')->select('a.*')->where('a.receivable_id',$invoice)->where('a.amount_delta >',0)->where('NOT EXISTS(SELECT 1 FROM payment_allocations x WHERE x.reverses_allocation_id=a.id)',null,false)->orderBy('a.id','DESC');if($receipt)$query->where('a.receipt_id',$receipt);
        foreach($query->get()->getResultArray() as $r){if(!$amount)break;$take=min($amount,(int)$r['amount_delta']);$this->allocate((int)$r['receipt_id'],$invoice,-(int)$r['amount_delta'],$key.':reverse:'.$r['id'],$reason,$actor,(int)$r['id']);$keep=(int)$r['amount_delta']-$take;if($keep)$this->allocate((int)$r['receipt_id'],$invoice,$keep,$key.':keep:'.$r['id'],$reason,$actor);$amount-=$take;}
        if($amount)throw new DomainException('Không đủ phân bổ để giải phóng.');
    }
    public function adjust(array $p,int $target,string $key,string $reason,int $actor): array
    {
        $db=db_connect();$r=$this->invoice($p,true,$actor);$this->release($r['id'],null,max(0,$r['allocated']-$target),$key,$reason,$actor);$delta=$target-$r['total'];
        if($delta)$db->table('receivable_adjustments')->insert(['receivable_id'=>$r['id'],'delta'=>$delta,'reason'=>$reason,'adjustment_key'=>$key,'created_at'=>gmdate('Y-m-d H:i:s'),'created_by'=>$actor]);
        (new AuditService())->record($actor,'finance.fee.adjusted','receivables',$r['id'],$r,['total'=>$target,'delta'=>$delta],$reason);return $this->invoice($p);
    }
    public function applyCredit(array $p,int $amount,string $key,string $reason,int $actor): void
    {
        $invoice=$this->invoice($p,true,$actor);if($amount>$invoice['debt'] || $amount>$this->credit((int)$p['student_id']))throw new DomainException('Số tiền vượt số dư hoặc công nợ.');$left=$amount;
        foreach($this->creditRows((int)$p['student_id']) as $r){$take=min($left,$r['credit']);if($take)$this->allocate((int)$r['id'],$invoice['id'],$take,$key.':allocate:'.$r['id'],$reason,$actor);$left-=$take;if(!$left)break;}
        if($left)throw new DomainException('Không đủ số dư để thanh toán.');(new AuditService())->record($actor,'finance.credit.applied','receivables',$invoice['id'],null,['amount'=>$amount],$reason);
    }
    public function refund(int $receipt,int $amount,string $day,string $method,string $key,string $reason,int $actor): int
    {
        $db=db_connect();$r=$db->table('cash_transactions')->where(['id'=>$receipt,'kind'=>'receipt'])->get()->getRowArray();if(!$r)throw new DomainException('Không tìm thấy phiếu thu.');$source=null;foreach($this->creditRows((int)$r['student_id']) as $row)if((int)$row['id']===$receipt)$source=$row;
        if(!$source||$amount>(int)$source['amount']-(int)$source['refunded'])throw new DomainException('Hoàn vượt tiền thực nhận còn lại.');
        $needed=max(0,$amount-$source['credit']);
        if($needed){$invoices=$db->table('payment_allocations')->select('receivable_id,SUM(amount_delta) total')->where('receipt_id',$receipt)->groupBy('receivable_id')->orderBy('receivable_id','DESC')->get()->getResultArray();foreach($invoices as $i){$take=min($needed,max(0,(int)$i['total']));if($take)$this->release((int)$i['receivable_id'],$receipt,$take,$key.':'.$i['receivable_id'],$reason,$actor);$needed-=$take;if(!$needed)break;}}
        if($needed)throw new DomainException('Không giải phóng đủ tiền để hoàn.');$db->table('cash_transactions')->insert(['student_id'=>$r['student_id'],'receipt_no'=>$this->number('PT'),'kind'=>'refund','amount'=>$amount,'method'=>$method,'occurred_at'=>$day.' 05:00:00','parent_receipt_id'=>$receipt,'refund_type'=>'refund','reason'=>$reason,'receipt_snapshot'=>json_encode(['source_receipt'=>$receipt]),'request_key'=>$key,'created_at'=>gmdate('Y-m-d H:i:s'),'created_by'=>$actor]);$id=(int)$db->insertID();(new AuditService())->record($actor,'finance.refund.posted','cash_transactions',$id,null,['amount'=>$amount,'receipt_id'=>$receipt],$reason);return $id;
    }
}
