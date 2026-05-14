<?php
require_once '../admin/layout_header.php';
require_once '../../config/database.php';

$userId = $_SESSION['user_id'];

/* =========================
   DATOS REALES
========================= */

$stmt = $pdo->prepare("
SELECT 
    COALESCE((SELECT SUM(monto) FROM ingresos WHERE usuario_id=? AND MONTH(fecha)=MONTH(CURRENT_DATE()) AND estado='activo'),0) AS ingresos,
    COALESCE((SELECT SUM(monto) FROM gastos WHERE usuario_id=? AND MONTH(fecha)=MONTH(CURRENT_DATE()) AND estado='activo'),0) AS gastos
");

$stmt->execute([$userId, $userId]);
$data = $stmt->fetch();

$ingresosMes = $data['ingresos'];
$gastosMes   = $data['gastos'];

$balance = $ingresosMes - $gastosMes;
$presupuesto = 10000; // puedes conectarlo a BD luego
$usoPresupuesto = $presupuesto > 0 ? ($gastosMes / $presupuesto) * 100 : 0;

?>

<style>

/* UI GENERAL */
.bg-purple-custom{
    background: linear-gradient(135deg,#6c63ff,#8b86ff);
}

.direct-chat-messages{
    height: 480px;
    overflow-y: auto;
    background: #f4f6fb;
    padding: 15px;
}

/* IA */
.ai-bubble{
    background: #fff;
    border-radius: 18px 18px 18px 5px;
    padding: 12px;
    max-width: 85%;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.user-bubble{
    background: #5b5ce2;
    color: #fff;
    border-radius: 18px 18px 5px 18px;
    padding: 12px;
    max-width: 85%;
}

/* RECOMENDACIONES */
.rec-card{
    background: #f8f9ff;
    border-left: 5px solid #6c63ff;
    padding: 10px;
    margin-bottom: 10px;
    border-radius: 10px;
}

</style>

<div class="content-header">
  <div class="container-fluid">
    <h1>🤖 Asistente Financiero IA</h1>
  </div>
</div>

<section class="content">
<div class="container-fluid">

<!-- =========================
 RESUMEN
========================= -->

<div class="row mb-3">

    <div class="col-md-4">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>$<?= number_format($gastosMes,2) ?></h3>
                <p>Gastos del Mes</p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>$<?= number_format($ingresosMes,2) ?></h3>
                <p>Ingresos del Mes</p>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?= number_format($usoPresupuesto,1) ?>%</h3>
                <p>Uso del Presupuesto</p>
            </div>
        </div>
    </div>

</div>

<!-- =========================
 ANALISIS IA
========================= -->

<div class="alert alert-info">

<b>🤖 Análisis Inteligente</b><br><br>

<?php if($balance > 0): ?>
💰 Estás ganando más de lo que gastas por <b>$<?= number_format($balance,2) ?></b>.
<?php elseif($balance == 0): ?>
📊 Estás en equilibrio financiero.
<?php else: ?>
🚨 Estás en déficit de <b>$<?= number_format(abs($balance),2) ?></b>.
<?php endif; ?>

<br><br>

<?php if($usoPresupuesto < 60): ?>
😊 Excelente control del presupuesto.
<?php elseif($usoPresupuesto < 85): ?>
⚠️ Control moderado del presupuesto.
<?php else: ?>
🚨 Alto consumo del presupuesto.
<?php endif; ?>

</div>

<!-- =========================
 CONTENIDO
========================= -->

<div class="row">

<!-- IA PANEL -->
<div class="col-md-4">

<div class="card">
<div class="card-header bg-purple-custom text-white">
<h5>💡 Recomendaciones IA</h5>
</div>
<div class="card-body" id="ia-recommendations">
Cargando...
</div>
</div>

<div class="card mt-3">
<div class="card-header">
<h5>🏷️ Clasificador IA</h5>
</div>
<div class="card-body">

<input id="ipt-class" class="form-control" placeholder="Ej: Uber, Netflix">

<button class="btn btn-primary mt-2" onclick="classifyExpense()">
Clasificar
</button>

<div id="class-result" class="mt-2"></div>

</div>
</div>

</div>

<!-- CHAT -->
<div class="col-md-8">

<div class="card">

<div class="card-body direct-chat-messages" id="chat-box">

<div class="ai-bubble">
👋 Hola, soy tu asistente financiero.<br><br>
Puedo ayudarte con:
<ul>
<li>💰 Ingresos</li>
<li>💸 Gastos</li>
<li>📊 Presupuesto</li>
<li>🔮 Predicciones</li>
</ul>
</div>

</div>

<div class="card-footer">

<div class="input-group">
<input id="chat-msg" class="form-control" placeholder="Escribe..." />
<button class="btn btn-primary" onclick="sendMessage()">Enviar</button>
</div>

</div>

</div>

</div>

</div>

</div>
</section>

<script>

/* =========================
 RECOMENDACIONES IA
========================= */
document.addEventListener("DOMContentLoaded", () => {

fetch("/sis-financiero/api/ia_logic.php?action=recommendations")
.then(r => r.json())
.then(data => {

let html = "";

if (!data || data.length === 0) {
    html = "<div class='text-muted'>Sin recomendaciones</div>";
} else {
    data.forEach(r => {
        html += `<div class='rec-card'>💡 ${r}</div>`;
    });
}

document.getElementById("ia-recommendations").innerHTML = html;

});

});

/* =========================
 CLASIFICADOR
========================= */
function classifyExpense(){

let word = document.getElementById("ipt-class").value;

fetch("/sis-financiero/api/ia_logic.php?action=classify&word="+encodeURIComponent(word))
.then(r=>r.json())
.then(d=>{
    document.getElementById("class-result").innerHTML = d.response;
});

}

/* =========================
 CHAT
========================= */
function sendMessage(){

let input = document.getElementById("chat-msg");
let msg = input.value.trim();
if(!msg) return;

append("Tú",msg,"right");
input.value="";

fetch("/sis-financiero/api/ia_logic.php?action=chat",{
method:"POST",
headers:{"Content-Type":"application/json"},
body:JSON.stringify({message:msg})
})
.then(r=>r.json())
.then(d=>{
    append("IA",d.response,"left");
});

}

/* =========================
 UI CHAT
========================= */
function append(sender,text,side){

let cls = side==="right" ? "user-bubble" : "ai-bubble";

let html = `
<div style="margin:8px 0; display:flex; justify-content:${side==="right"?"flex-end":"flex-start"}">
<div class="${cls}">
${text}
</div>
</div>`;

document.getElementById("chat-box").insertAdjacentHTML("beforeend",html);

document.getElementById("chat-box").scrollTop = document.getElementById("chat-box").scrollHeight;
}

</script>

<?php require_once '../admin/layout_footer.php'; ?>