package main

import (
 "context"
 "encoding/json"
 "errors"
 "fmt"
 "io"
 "log"
 "net/http"
 "os"
 "os/signal"
 "strings"
 "syscall"
 "time"

 enumspb "go.temporal.io/api/enums/v1"
 "go.temporal.io/api/serviceerror"
 "go.temporal.io/sdk/client"
 "go.temporal.io/sdk/temporal"
 "go.temporal.io/sdk/worker"
 "go.temporal.io/sdk/workflow"
)

const queue = "affiliate-click-settlement"

type Backend struct { URL, Secret string; HTTP *http.Client }
func (b *Backend) request(ctx context.Context, method, path string, target any) error {
 req, err := http.NewRequestWithContext(ctx, method, b.URL+path, nil)
 if err != nil { return err }
 req.Header.Set("X-Workflow-Secret", b.Secret)
 response, err := b.HTTP.Do(req)
 if err != nil { return err }
 defer response.Body.Close()
 if response.StatusCode == 404 { return temporal.NewNonRetryableApplicationError("click missing", "NotFound", nil) }
 if response.StatusCode != 200 { return fmt.Errorf("backend HTTP %d", response.StatusCode) }
 return json.NewDecoder(io.LimitReader(response.Body, 65536)).Decode(target)
}
func (b *Backend) Settle(ctx context.Context, id string) (string,error) {
 var result struct { Status string }
 if err := b.request(ctx,"POST","/internal/workflows/click/"+id,&result); err != nil { return "",err }
 switch result.Status { case "settled","rejected","unfunded": return result.Status,nil }
 return "",errors.New("click not terminal")
}
func ClickWorkflow(ctx workflow.Context, id string) (string,error) {
 ctx=workflow.WithActivityOptions(ctx,workflow.ActivityOptions{
  StartToCloseTimeout: 30*time.Second,
  ScheduleToCloseTimeout: 30*time.Minute,
  RetryPolicy: &temporal.RetryPolicy{InitialInterval:2*time.Second,BackoffCoefficient:2,MaximumInterval:time.Minute,MaximumAttempts:10},
 })
 var result string
 err:=workflow.ExecuteActivity(ctx,"Settle",id).Get(ctx,&result)
 return result,err
}
func dispatch(ctx context.Context,c client.Client,b *Backend) {
 ticker:=time.NewTicker(5*time.Second);defer ticker.Stop()
 for {
  var pending struct { Items []string }
  call,cancel:=context.WithTimeout(ctx,10*time.Second)
  err:=b.request(call,"GET","/internal/workflows/pending",&pending);cancel()
  if err!=nil { log.Printf("pending: %v",err) } else {
   for _,id:=range pending.Items {
    if ctx.Err()!=nil { return }
    call,cancel:=context.WithTimeout(ctx,5*time.Second)
    _,err:=c.ExecuteWorkflow(call,client.StartWorkflowOptions{ID:"click-"+id,TaskQueue:queue,WorkflowIDReusePolicy:enumspb.WORKFLOW_ID_REUSE_POLICY_ALLOW_DUPLICATE_FAILED_ONLY,WorkflowExecutionErrorWhenAlreadyStarted:true},ClickWorkflow,id)
    cancel()
    var exists *serviceerror.WorkflowExecutionAlreadyStarted
    if err!=nil&&!errors.As(err,&exists){log.Printf("start %s: %v",id,err)}
   }
  }
  select {case <-ctx.Done():return;case <-ticker.C:}
 }
}
func main(){
 secret:=os.Getenv("WORKFLOW_SECRET")
 if len(secret)<32 {log.Fatal("WORKFLOW_SECRET must contain at least 32 characters")}
 ctx,stop:=signal.NotifyContext(context.Background(),os.Interrupt,syscall.SIGTERM);defer stop()
 var c client.Client
 for {
  var err error
  c,err=client.Dial(client.Options{HostPort:os.Getenv("TEMPORAL_ADDRESS")})
  if err==nil{break}
  log.Printf("Temporal unavailable: %v",err)
  select{case <-ctx.Done():return;case <-time.After(5*time.Second):}
 }
 defer c.Close()
 b:=&Backend{URL:strings.TrimRight(os.Getenv("BACKEND_URL"),"/"),Secret:secret,HTTP:&http.Client{Timeout:20*time.Second,CheckRedirect:func(*http.Request,[]*http.Request)error{return http.ErrUseLastResponse}}}
 w:=worker.New(c,queue,worker.Options{MaxConcurrentActivityExecutionSize:2})
 w.RegisterWorkflow(ClickWorkflow)
 w.RegisterActivity(b.Settle)
 if err:=w.Start();err!=nil{log.Fatal(err)}
 defer w.Stop()
 dispatch(ctx,c,b)
}
