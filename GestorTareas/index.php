<?php
// Configuración de la base de datos
$host = 'localhost';
$dbname = 'gestor_tareas';
$username = 'root';
$password = '';

// Crear conexión
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

$mensaje = '';
$tipoMensaje = '';

// Procesar cambio de estado
if (isset($_GET['cambiar_estado']) && isset($_GET['estado'])) {
    $id = intval($_GET['cambiar_estado']);
    $nuevoEstado = $_GET['estado'];
    
    $estadosValidos = ['pendiente', 'en_progreso', 'completada'];
    if (in_array($nuevoEstado, $estadosValidos)) {
        try {
            $sql = "UPDATE tareas SET estado = :estado WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':estado' => $nuevoEstado, ':id' => $id]);
            $mensaje = "✓ Estado actualizado correctamente";
            $tipoMensaje = "success";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } catch(PDOException $e) {
            $mensaje = "Error al actualizar: " . $e->getMessage();
            $tipoMensaje = "error";
        }
    }
}

// Procesar formulario de nueva tarea
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $estado = $_POST['estado'];

    if (!empty($titulo)) {
        try {
            $sql = "INSERT INTO tareas (titulo, descripcion, estado) VALUES (:titulo, :descripcion, :estado)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':titulo' => $titulo,
                ':descripcion' => $descripcion,
                ':estado' => $estado
            ]);
            $mensaje = "✓ Tarea agregada exitosamente";
            $tipoMensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "Error al agregar tarea: " . $e->getMessage();
            $tipoMensaje = "error";
        }
    } else {
        $mensaje = "⚠ El título es obligatorio";
        $tipoMensaje = "error";
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    try {
        $sql = "DELETE FROM tareas WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        $mensaje = "✓ Tarea eliminada";
        $tipoMensaje = "success";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch(PDOException $e) {
        $mensaje = "Error al eliminar: " . $e->getMessage();
        $tipoMensaje = "error";
    }
}

// Obtener todas las tareas
try {
    $sql = "SELECT * FROM tareas ORDER BY fecha_creacion DESC";
    $result = $conn->query($sql);
    $tareas = $result->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $mensaje = "Error al obtener tareas: " . $e->getMessage();
    $tipoMensaje = "error";
    $tareas = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor de Tareas</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 30px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-size: 2.5em;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.5em;
        }
        .form-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        input[type="text"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: inherit;
        }
        input[type="text"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s;
        }
        button:hover {
            background: #5568d3;
        }
        .tasks-grid {
            display: grid;
            gap: 15px;
        }
        .task-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
            gap: 15px;
        }
        .task-title {
            font-size: 1.3em;
            font-weight: 700;
            color: #333;
            flex: 1;
            word-break: break-word;
        }
        .task-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .status-pendiente {
            background: #fff3cd;
            color: #856404;
        }
        .status-en_progreso {
            background: #cce5ff;
            color: #004085;
        }
        .status-completada {
            background: #d4edda;
            color: #155724;
        }
        .task-description {
            color: #666;
            margin: 10px 0;
            line-height: 1.5;
        }
        .task-meta {
            font-size: 12px;
            color: #999;
            margin-top: 10px;
        }
        .task-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-estado {
            background: #28a745;
            padding: 6px 12px;
            font-size: 13px;
            text-decoration: none;
            color: white;
            display: inline-block;
            border-radius: 5px;
            transition: background 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-estado:hover {
            background: #218838;
        }
        .btn-estado.pendiente {
            background: #ffc107;
        }
        .btn-estado.pendiente:hover {
            background: #e0a800;
        }
        .btn-estado.en_progreso {
            background: #17a2b8;
        }
        .btn-estado.en_progreso:hover {
            background: #138496;
        }
        .btn-estado.completada {
            background: #28a745;
        }
        .btn-estado.completada:hover {
            background: #218838;
        }
        .btn-delete {
            background: #dc3545;
            padding: 6px 12px;
            font-size: 13px;
            text-decoration: none;
            color: white;
            display: inline-block;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .empty-state p {
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Gestor de Tareas</h1>

        <?php if (!empty($mensaje)): ?>
            <div class="message <?php echo $tipoMensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Formulario para agregar tareas -->
        <div class="form-container">
            <h2>➕ Nueva Tarea</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="titulo">Título:</label>
                    <input type="text" id="titulo" name="titulo" required>
                </div>
                <div class="form-group">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion"></textarea>
                </div>
                <div class="form-group">
                    <label for="estado">Estado:</label>
                    <select id="estado" name="estado">
                        <option value="pendiente">Pendiente</option>
                        <option value="en_progreso">En Progreso</option>
                        <option value="completada">Completada</option>
                    </select>
                </div>
                <button type="submit" name="agregar">Agregar Tarea</button>
            </form>
        </div>

        <!-- Lista de tareas -->
        <h2>📝 Mis Tareas</h2>
        <div class="tasks-grid">
            <?php if (count($tareas) > 0): ?>
                <?php foreach($tareas as $tarea): ?>
                    <?php
                        $statusClass = "status-" . $tarea['estado'];
                        $statusText = str_replace('_', ' ', ucfirst($tarea['estado']));
                    ?>
                    <div class="task-card">
                        <div class="task-header">
                            <div class="task-title"><?php echo htmlspecialchars($tarea['titulo']); ?></div>
                            <span class="task-status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                        </div>
                        
                        <?php if (!empty($tarea['descripcion'])): ?>
                            <div class="task-description"><?php echo nl2br(htmlspecialchars($tarea['descripcion'])); ?></div>
                        <?php endif; ?>
                        
                        <div class="task-meta">
                            Creada: <?php echo date('d/m/Y H:i', strtotime($tarea['fecha_creacion'])); ?>
                        </div>
                        
                        <div class="task-actions">
                            <?php if ($tarea['estado'] != 'pendiente'): ?>
                                <a href="?cambiar_estado=<?php echo $tarea['id']; ?>&estado=pendiente" 
                                   class="btn-estado pendiente">
                                    ⏸️ Pendiente
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($tarea['estado'] != 'en_progreso'): ?>
                                <a href="?cambiar_estado=<?php echo $tarea['id']; ?>&estado=en_progreso" 
                                   class="btn-estado en_progreso">
                                    ⚙️ En Progreso
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($tarea['estado'] != 'completada'): ?>
                                <a href="?cambiar_estado=<?php echo $tarea['id']; ?>&estado=completada" 
                                   class="btn-estado completada">
                                    �
 Completada
                                </a>
                            <?php endif; ?>
                            
                            <a href="?eliminar=<?php echo $tarea['id']; ?>" 
                               class="btn-delete" 
                               onclick="return confirm('¿Estás seguro de eliminar esta tarea?')">
                                🗑️ Eliminar
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>📭 No hay tareas registradas</p>
                    <p>¡Agrega tu primera tarea usando el formulario de arriba!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>