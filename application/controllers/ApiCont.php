<?php
    defined('BASEPATH') OR exit('No direct script access allowed');
    use chriskacerguis\RestServer\RestController;    
    require(APPPATH . 'libraries\RestController.php');
    
    class Api extends RestController {
        
        function __construct()
        {
            // Construct the parent class
            parent::__construct();
            //$this->output->enable_profiler(TRUE);
        }
        
       		// API SUNASS // 
		
		public function usuarios_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}	
			
			$tipo_busqueda = $this->post( 'tipo_busqueda' );
			$query = strtoupper($this->post( 'query' ));
			$offset = $this->post( 'offset' );
			$limit = $this->post( 'limit' );
			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
				
			$c=0;$c1=0;
			$resultados = [];
				
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
					if(isset($tipo_busqueda) && isset($query) && isset($offset) && isset($limit))
					{
						$cadenaorderby = "";
						$cadenawhere = "";
						$cadenapaginacion = " limit $limit offset $offset";
						
						$cadenaconsulta = "SELECT c.propietario AS nombre,td.abreviado as tipo_documento ,c.nrodocumento AS numero_documento, c.direcciondistribucion AS direccion, c.nroinscripcion AS suministro, e.descripcion AS estado, ts.descripcion AS tipo_servicio, tp.descripcion AS clasificacion, ct.descripcion AS categoria, 'SIN DATOS' AS actividad, 
													CASE
														WHEN c.tipofacturacion = 0 THEN 'ASIGNADO'::text
														ELSE 
														CASE
															WHEN c.tipofacturacion = 1 THEN 'PROMEDIO'::text
															ELSE 'DIFERENCIA DE LECTURAS'::text
														END
													END AS tipo_facturacion, (SELECT count(*) AS count
													   FROM catastro.unidadesusoclientes
													  WHERE unidadesusoclientes.nroinscripcion = c.nroinscripcion) AS num_unidades, 
													CASE
														WHEN length(c.nromed::text) > 0 THEN c.nromed
														ELSE 'SIN MEDIDOR'::character varying
													END AS num_medidor, c.fechareg AS fecha_instalacion, c.lecturaultima AS lectura_inicial, cx.horasabastecimiento AS horario_abastecimiento, c.nroinscripcion AS codigo_catastral, se.descripcion AS sector, (('http://38.43.150.241/e-siincoweb/consulta/consultas/ficha_catastral.php?nroinscripcion='::text || c.nroinscripcion) || '&codsuc='::text) || c.codsuc AS ficha_catastral, 'http://38.43.150.241/e-siincoweb/consulta/consultas/tarifa/estructuratarifaria.pdf' AS estructura_tarifaria
											   FROM catastro.clientes c
											   LEFT JOIN estadoservicio e ON c.codestadoservicio::smallint = e.codestadoservicio::smallint
											   LEFT JOIN tiposervicio ts ON c.codtiposervicio::smallint = ts.codtiposervicio::smallint
											   LEFT JOIN sectores se ON c.codsector::smallint = se.codsector::smallint AND c.codsuc::smallint = se.codsuc::smallint
											   LEFT JOIN catastro.conexiones cx ON cx.nroinscripcion = c.nroinscripcion and c.codsuc=cx.codsuc
											   LEFT JOIN tipopredio tp ON cx.tipopredio = tp.codtipopredio
											   left join public.tipodocumento td on c.codtipodocumento = td.codtipodocumento
											   LEFT JOIN facturacion.categoriatarifaria ct ON c.catetar::smallint = ct.codcategoriatar::smallint";
						
						if($tipo_busqueda=="suministro"){
							$cadenawhere = " where c.nroinscripcion = $query";
							//$cadenawhere = " where c.nroinscripcion::character like '%$query%'";
							$cadenaorderby = " order by c.nroinscripcion ASC";
						}
						
						if($tipo_busqueda=="DNI" OR $tipo_busqueda=="dni"){
							$cadenawhere = " where td.abreviado = 'DNI' and c.nrodocumento like '%$query%'";
							$cadenaorderby = " order by c.nrodocumento ASC";
						}
					
						if($tipo_busqueda=="RUC" OR $tipo_busqueda=="ruc"){
							$cadenawhere = " where td.abreviado = 'RUC' and c.nrodocumento like '%$query%'";
							$cadenaorderby = " order by c.nrodocumento ASC";
						}
						
						if($tipo_busqueda=="CE" OR $tipo_busqueda=="ce"){
							$cadenawhere = " where td.abreviado = 'CE' and c.nrodocumento like '%$query%'";
							$cadenaorderby = " order by c.nrodocumento ASC";
						}				
						
						if($tipo_busqueda=="PAS" OR $tipo_busqueda=="pas"){
							$cadenawhere = " where td.abreviado = 'PAS' and c.nrodocumento like '%$query%'";
							$cadenaorderby = " order by c.nrodocumento ASC";
						}
						
						if($tipo_busqueda=="OTRO" OR $tipo_busqueda=="otro"){
							$cadenawhere = " where td.abreviado not in ('DNI','RUC','CE','PAS','dni','ruc','ce','pas') and c.nrodocumento like '%$query%'";
							$cadenaorderby = " order by c.nrodocumento ASC";
						}
						
						if($tipo_busqueda=="nombre"){
							$cadenawhere = " where c.propietario like '%$query%'";
							$cadenaorderby = " order by c.propietario ASC";
						}
							
						if($tipo_busqueda=="direccion"){
							$cadenawhere = " where c.direcciondistribucion like '%$query%'";
							$cadenaorderby = " order by c.direcciondistribucion ASC";
						}
						
						$cadenafinal = $cadenaconsulta.$cadenawhere.$cadenaorderby;						
												
						$query = $this->db->query($cadenafinal);
						$c = $query->num_rows();
						
						$cadenafinal = $cadenaconsulta.$cadenawhere.$cadenaorderby.$cadenapaginacion;						
						//die($cadenafinal);
						$query = $this->db->query($cadenafinal);
						$result =  $query->result();
						

						if ($result)
						{
							foreach($result as $row)
							{
								$resultados[$c1] = [
								"nombre"=> $row->nombre,
								"tipo_documento"=> $row->tipo_documento,
								"numero_documento"=> $row->numero_documento,
								"direccion"=> trim($row->direccion),
								"suministro"=> $row->suministro,
								"estado"=> $row->estado,
								"tipo_servicio"=> $row->tipo_servicio,
								"clasificacion"=> $row->clasificacion,
								"categoria"=> $row->categoria,
								"actividad"=> $row->actividad,
								"tipo_facturacion"=> $row->tipo_facturacion,
								"num_unidades"=> (int)$row->num_unidades,
								"num_medidor"=> $row->num_medidor,
								"fecha_instalacion"=> $row->fecha_instalacion,
								"lectura_inicial"=> (int)$row->lectura_inicial,
								"horario_abastecimiento"=> $row->horario_abastecimiento,
								"codigo_catastral"=> $row->codigo_catastral,
								"sector"=> $row->sector,
								"ficha_catastral"=> $row->ficha_catastral,
								"estructura_tarifaria"=> $row->estructura_tarifaria                      
								];
								$c1++;
							}	
							
							 $this->response([
								'status' => true,						
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1,
								'resultados' => $resultados
							], 200);
						}
						else
						{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );
						}				
							
					}
					else
					{								
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}		
				}
				else
				{					
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrecta'
						], 400 );
				}
			}
			else
			{
				$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
			}
				
		}
		
		public function operaciones_post()
		{
			
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{				
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}	
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );
			$c=0;$c1=0;
			$operaciones = [];
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW']; 
			$separar=[];
			$separar = explode("-", $suministro);
			$codsucnew=	$separar[0];
			$suministronew= $separar[1];

			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
					if(isset($suministro) && isset($offset) && isset($limit))
					{

						$SqlOperaciones="SELECT dp.nroinscripcion,'Pago de'||' '||d.descripcion as concepto,dp.fechareg as fecha_pago,SUM(dp.importe) as monto
						FROM cobranza.detpagos dp 
						INNER JOIN cobranza.cabpagos cp ON (dp.codemp=cp.codemp and dp.codsuc = cp.codsuc AND dp.nroinscripcion = cp.nroinscripcion AND dp.nropago = cp.nropago) 
						inner join reglasnegocio.documentos as d on(d.coddocumento=dp.coddocumento and dp.codsuc=d.codsuc)
						WHERE  cp.anulado in (0) /*registrado, anulado */  and dp.nroinscripcion=$suministronew and dp.codsuc=  $codsucnew
						group by dp.nroinscripcion,dp.fechareg,d.descripcion
						order by dp.fechareg ";
						 			//die($SqlOperaciones);			
												
						$query = $this->db->query($SqlOperaciones);
						$c = $query->num_rows();
						
								
						$cadenapaginacion = " limit $limit offset $offset";	 
						 
						$query = $this->db->query($SqlOperaciones.$cadenapaginacion);
						$result =  $query->result();
						
						if ($result){
							
							foreach($result as $row){					
								$operaciones[$c1] = [
								"fecha_pago"=> $row->fecha_pago,
								"concepto"=> $row->concepto,
								"monto"=> (float)$row->monto
								];
								$c1++;
							}	
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1,
								'operaciones' => $operaciones                                            
							], 200);						
						}
						else{					
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}			
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );	
			}
		}
		
		public function recibos_post()
		{
			
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{				
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$operaciones = [];
			$separar=[];
			$separar = explode("-", $suministro);
			$codsucnew=	$separar[0];
			$suministronew= $separar[1];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{			
			
					if(isset($suministro) && isset($offset) && isset($limit))
					{
						
						$sqlRecibo="SELECT f.anio||'-'||f.mes as periodo, sum(df.importe) as monto, case when df.estadofacturacion=1 then 'PENDIENTE' when df.estadofacturacion=2 then 'PAGADO' ELSE 'NINGUNO'  end as estado, f.fechavencimiento as fecha_vencimiento,
						(('http://38.43.150.241/e-siincoweb/consulta/consultas/gotitas.php?codcliente='::text || f.nroinscripcion) || '&codsuc='::text ||$codsucnew||'&codciclo=1&anio='::text ||f.anio||'&mes='::text ||f.mes) AS link_recibo_pdf
							   FROM facturacion.cabfacturacion f
								JOIN facturacion.detfacturacion df ON (f.codemp = df.codemp) AND (f.codsuc = df.codsuc) AND (f.nrofacturacion = df.nrofacturacion) AND (f.nroinscripcion = df.nroinscripcion) AND (f.codciclo = df.codciclo)  
								WHERE f.codemp = 1 AND f.codsuc = $codsucnew AND df.nroinscripcion = $suministronew  AND categoria NOT IN(2)  and f.nrodocumento>0
								group by f.anio, f.mes,df.estadofacturacion, f.fechavencimiento, f.nroinscripcion, f.codsuc
								order by f.fechavencimiento";
								//die($sqlRecibo);
						$query = $this->db->query($sqlRecibo);
						$c = $query->num_rows();
						
								
						$cadenapaginacion = " limit $limit offset $offset";	 
						 
						$query = $this->db->query($sqlRecibo.$cadenapaginacion);
						$result =  $query->result(); 
						
						if ($result){
							
							foreach($result as $row){					
								$operaciones[$c1] = [
								"periodo"=> $row->periodo,
								"monto"=> (float)$row->monto,
								"estado"=> $row->estado,
								"fecha_vencimiento"=> $row->fecha_vencimiento,
								"link_recibo_pdf"=> $row->link_recibo_pdf
								];
								$c1++;
							}	
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1 ,
								'recibos' => $operaciones                                            
							], 200);
						}
						else{					
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}			
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
		}
		
		public function lecturas_post()
		{
			
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{	
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$lecturas = [];
			$separar=[];
			$separar = explode("-", $suministro);
			$codsucnew=	$separar[0];
			$suministronew= $separar[1];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
			
					if(isset($suministro) && isset($offset) && isset($limit))
					{
						
						$sqlLecturas="SELECT f.anio||'-'||f.mes as periodo, sum(df.importe) as monto, case when df.estadofacturacion=1 then 'PENDIENTE' when df.estadofacturacion=2 then 'PAGADO' ELSE 'NINGUNO'  end as estado, f.fechavencimiento as fecha_vencimiento,
						(('http://38.43.150.241/e-siincoweb/consulta/consultas/gotitas.php?codcliente='::text || f.nroinscripcion) || '&codsuc='::text ||$codsucnew||'&codciclo=1&anio='::text ||f.anio||'&mes='::text ||f.mes) AS link_recibo_pdf
							   FROM facturacion.cabfacturacion f
								JOIN facturacion.detfacturacion df ON (f.codemp = df.codemp) AND (f.codsuc = df.codsuc) AND (f.nrofacturacion = df.nrofacturacion) AND (f.nroinscripcion = df.nroinscripcion) AND (f.codciclo = df.codciclo)  
								WHERE f.codemp = 1 AND f.codsuc = $codsucnew AND df.nroinscripcion = $suministronew  AND categoria NOT IN(2)  and f.nrodocumento>0
								group by f.anio, f.mes,df.estadofacturacion, f.fechavencimiento, f.nroinscripcion, f.codsuc
								order by f.fechavencimiento";
								//die($sqlRecibo);
						$query = $this->db->query($sqlLecturas);
						$c = $query->num_rows();
						
								
						$cadenapaginacion = " limit $limit offset $offset";	 
						 
						$query = $this->db->query($sqlLecturas.$cadenapaginacion);
						$result =  $query->result(); 							
						
						if ($result)
						{
							foreach($result as $row)
							{
								$atipico=true;
								if($row->es_atipico=="false")
									$atipico = false;
								
								$lecturas[$c1] = [
								"periodo"=> $row->periodo,
								"numero_medidor"=> $row->numero_medidor,
								"codigo_observacion"=> $row->codigo_observacion,
								"lectura"=> (integer)$row->lectura,								
								"fecha_lectura"=> $row->fecha_lectura,
								"consumo_calculado"=> (integer)$row->consumo_calculado,
								"consumo_promedio"=> (integer)$row->consumo_promedio,
								"consumo_asignado"=> (integer)$row->consumo_asignado,
								"tipo_lectura"=> $row->tipo_lectura,
								"es_atipico"=> $atipico,
								"fecha_inspeccion"=> $row->fecha_inspeccion,
								"resultado_inspeccion"=> $row->resultado_inspeccion,
								"acta_inspeccion"=> $row->acta_inspeccion,
								"estado_medidor"=> $row->estado_medidor															
								];
								$c1++;
							}
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1 ,
								'lecturas' => $lecturas                                            
							], 200);
						}
						else{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}			
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
		}
		
		public function cierres_reaperturas_post()
		{
			
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{	
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$interrupciones = [];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
			
					if(isset($suministro) && isset($offset) && isset($limit))
					{
						
						$this->db->select('*');
						$this->db->where('suministro',$suministro);							
						$query = $this->db->get('api.cortes_reaperturas_usuarios');
						$result =  $query->result();
						
						foreach($result as $row){ $c++;}
						
						$this->db->select('*');	
						$this->db->limit($limit, $offset);
						$this->db->where('suministro',$suministro);							
						$query = $this->db->get('api.cortes_reaperturas_usuarios');
						$result =  $query->result();
							
						
						if ($result)
						{
							foreach($result as $row)
							{
								$interrupciones[$c1] = [
								"codigo_accion"=> $row->codigo_accion,
								"tipo_accion"=> $row->tipo_accion,
								"fecha_ejecucion"=> $row->fecha_ejecucion,
								"motivo_accion"=> $row->motivo_accion,								
								"num_facturaciones_motivantes"=> (integer)$row->num_facturaciones_motivantes																		
								];
								$c1++;
							}
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1 ,
								'interrupciones' => $interrupciones                                            
							], 200);
						}
						else{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}			
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
			
			
		}
		
		public function medidores_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{	
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$medidores = [];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
			
					if(isset($suministro) && isset($offset) && isset($limit))
					{
						
						$this->db->select('*');
						$this->db->where('nroinscripcion',$suministro);							
						$query = $this->db->get('api.medidor_usuario');
						$result =  $query->result();
						
						foreach($result as $row){ $c++;}
						
						$this->db->select('*');	
						$this->db->limit($limit, $offset);
						$this->db->where('nroinscripcion',$suministro);							
						$query = $this->db->get('api.medidor_usuario');
						$result =  $query->result();
							
						
						if ($result)
						{
							foreach($result as $row)
							{
								$medidores[$c1] = [
								"numero_medidor"=> $row->numero_medidor,
								"fecha_instalacion"=> $row->fecha_instalacion,
								"fecha_registro"=> $row->fecha_registro,
								"ultima_lectura"=> (integer)$row->ultima_lectura,								
								"fecha_retiro_medidor"=> $row->fecha_retiro_medidor,
								"diametro_medidor" => $row->diametro_medidor,
								"link_retiro_medidor" => $row->link_retiro_medidor
								];
								$c1++;
							}
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1 ,
								'medidores' => $medidores                                            
							], 200);
						}
						else{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}			
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
			
			
		}
		
		public function fraccionamientototal_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{	
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' );
			
			$offset_fraccionamiento = $this->post( 'offset_fraccionamiento' ); 
			$limit_fraccionamiento = $this->post( 'limit_fraccionamiento' );
			
			$offset_cuota = $this->post( 'offset_cuota' ); 
			$limit_cuota = $this->post( 'limit_cuota' );
			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0; 
			$total_planes=0;
			$total_cuotas=0;
			$fraccionamientos = [];			
			
			if(isset($usuario) && isset($clave) && isset($offset_fraccionamiento) && isset($limit_fraccionamiento) && isset($offset_cuota) && isset($limit_cuota))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
			
					if(isset($suministro) && isset($offset_fraccionamiento) && isset($limit_fraccionamiento) && isset($offset_cuota) && isset($limit_cuota))
					{
						// planes de PENSIONES
						
						$cadenaconsultafinanciamiento = "select codemp, codsuc,nrorefinanciamiento 
														from facturacion.cabrefinanciamiento
														where nroinscripcion = $suministro";
														
						$queryAA = $this->db->query($cadenaconsultafinanciamiento);
						$resultAA =  $queryAA->result();
						
						foreach($resultAA as $row){ $total_planes++;}
						
						$cadenaconsultafinanciamientolimit = "select codemp, codsuc,nrorefinanciamiento 
														from facturacion.cabrefinanciamiento
														where nroinscripcion = $suministro 
														limit $limit_fraccionamiento offset $offset_fraccionamiento";
																		
						$query = $this->db->query($cadenaconsultafinanciamientolimit);
						$result =  $query->result();
									
						if ($result)
						{
							foreach($result as $row)
							{
								
								$nrofinanciamiento = $row->nrorefinanciamiento;
								$codsuc = $row->codsuc;
								$codemp = $row->codemp;
								
								$cadenaconsultadetalle = "select 'PENSIONES' as tipo_fraccionamiento,
											(
												SELECT count(*)	FROM facturacion.cabfacturacion f
														  INNER JOIN facturacion.origen_refinanciamiento o 
														  ON (f.codemp = o.codemp)  
														  AND (f.codsuc = o.codsuc)  
														  AND (f.codciclo = o.codciclo)  
														  AND (f.nrofacturacion = o.nrofacturacion)  
														  AND (f.nroinscripcion = o.nroinscripcion)
														  where o.codemp=cab.codemp 
														  and o.codsuc=cab.codsuc 
														  and o.nrorefinanciamiento=cab.nrorefinanciamiento
											) as facturaciones_consumo_fraccionadas,
											cab.totalrefinanciado as monto_fraccionado,
											cab.nrocuotas as numero_cuota,
											upper(est.descripcion) as estado,
											cab.fechaemision as fecha_solicitud_fraccionamiento,
											'http://190.116.174.201/e-siincoweb/aguatumbes/consultas/imprimirRefinanciamiento.php?id='||cab.nrorefinanciamiento||'&codsuc='||cab.codsuc as link_solicitud_fraccionamiento_pdf
											from facturacion.cabrefinanciamiento cab 
											left join public.estadorefinanciamiento est on cab.codestadorefinanciamiento = est.codestadorefinanciamiento
											where cab.nrorefinanciamiento =$nrofinanciamiento and cab.codsuc = $codsuc";
											
											
								$query2 = $this->db->query($cadenaconsultadetalle);
								$result2 =  $query2->Row();
								
								$fraccionamientos[$c]["tipo_fraccionamiento"] = $result2->tipo_fraccionamiento;
								$fraccionamientos[$c]["facturaciones_consumo_fraccionadas"] = (integer)$result2->facturaciones_consumo_fraccionadas;
								$fraccionamientos[$c]["monto_fraccionado"] =(float) $result2->monto_fraccionado;
								$fraccionamientos[$c]["numero_cuota"] = (integer) $result2->numero_cuota;								
								$fraccionamientos[$c]["estado"]= $result2->estado;
								$fraccionamientos[$c]["fecha_solicitud_fraccionamiento"]= $result2->fecha_solicitud_fraccionamiento;
								$fraccionamientos[$c]["link_solicitud_fraccionamiento_pdf"]= $result2->link_solicitud_fraccionamiento_pdf;								
																
								$cadenasosultacuota = "SELECT DISTINCT
												d.nrocuota as nrocuota,
												d.fechavencimiento as fecha_vencimiento,
												ec.descripcion as estado,
												SUM(d.importe - d.interes_compensatorio) as capital,
												sum(d.interes_compensatorio) as interes,
												sum(d.importe) as importe_total,
												d.fechapago as fecha_pago
												FROM facturacion.detrefinanciamiento as d
												INNER JOIN  public.estadocuota as ec ON (d.estadocuota = ec.estadocuota)
												where d.codsuc=$codsuc AND d.nrorefinanciamiento=$nrofinanciamiento
												group by d.nrocuota,d.totalcuotas,d.anio,d.mes,d.estadocuota,
												d.fechapago,d.fechavencimiento,ec.descripcion,d.fechapago
												ORDER BY d.nrocuota";
												
								$queryBB = $this->db->query($cadenasosultacuota);
								$resultBB =  $queryBB->result();
						
								foreach($resultBB as $row){ $total_cuotas++;}
								
								$cadenasosultacuotalimit = "SELECT DISTINCT
												d.nrocuota as nrocuota,
												d.fechavencimiento as fecha_vencimiento,
												ec.descripcion as estado,
												SUM(d.importe - d.interes_compensatorio) as capital,
												sum(d.interes_compensatorio) as interes,
												sum(d.importe) as importe_total,
												d.fechapago as fecha_pago
												FROM facturacion.detrefinanciamiento as d
												INNER JOIN  public.estadocuota as ec ON (d.estadocuota = ec.estadocuota)
												where d.codsuc=$codsuc AND d.nrorefinanciamiento=$nrofinanciamiento
												group by d.nrocuota,d.totalcuotas,d.anio,d.mes,d.estadocuota,
												d.fechapago,d.fechavencimiento,ec.descripcion,d.fechapago
												ORDER BY d.nrocuota
												 limit $limit_cuota offset $offset_cuota";
												
								$query3 = $this->db->query($cadenasosultacuotalimit);
								$result3 =  $query3->result();
								
								$c1=0;
								$cuotas = [];
								
								foreach($result3 as $row3)
								{
									$cuotas[$c1] = [
									"nrocuota"=> $row3->nrocuota,
									"fecha_vencimiento"=> $row3->fecha_vencimiento,
									"estado"=> $row3->estado,
									"capital"=> (float)$row3->capital,								
									"interes"=> (float)$row3->interes,
									"importe_total" => (float)$row3->importe_total,
									"fecha_pago" => $row3->fecha_pago									
									];
									$c1++;
								}
								
								$fraccionamientos[$c]["pagina_actual"]= (integer)($offset_cuota/$limit_cuota)+1;
								$fraccionamientos[$c]["total_resultados"]= $total_cuotas;
								$fraccionamientos[$c]["resultados_por_pagina"]= $c1;
								$fraccionamientos[$c]["cuotas"] = $cuotas;
								$c++;							
							}
						}

						// planes de COLATERALES 
						/*
						$sqlplanescolaterales = "select codemp, codsuc,nrocredito 
														from facturacion.cabcreditos
														where nroinscripcion = $suministro";
						
						$queryC = $this->db->query($sqlplanescolaterales);
						$resultC =  $queryC->result();
						
						if ($resultC)
						{
							foreach($resultC as $rowC)
							{
								$creditoC = $rowC->nrocredito;
								$codsucC = $rowC->codsuc;
								$codempC = $rowC->codemp;
								
								$cadenaconsultadetalleC = "select 'COLATERALES' as tipo_fraccionamiento,
															(
																SELECT count(*)	FROM facturacion.detcabcreditos f where f.codsuc=$codsucC and f.nrocredito=cab.nrocredito
															) as facturaciones_consumo_fraccionadas,
															cab.imptotal as monto_fraccionado,
															(
																SELECT count(*)
																FROM facturacion.detcreditos as d
																INNER JOIN  public.estadocuota as ec ON (d.estadocuota = ec.estadocuota)
																where d.codsuc=$codsucC AND d.nrocredito=cab.nrocredito	
															) as numero_cuota,
															(case when estareg=0 then 'ANULADO' ELSE CASE WHEN estareg=1 THEN 'INGRESADO' else case when estareg=3 then 'CANCELADO' ELSE 'DESCONOCIDO' END END END ) as estado,
															cab.fechareg as fecha_solicitud_fraccionamiento,
															'http://190.116.174.201/e-siincoweb/aguatumbes/consultas/imprimirCredito.php?id='||cab.nrocredito||'&codsuc='||cab.codsuc as link_solicitud_fraccionamiento_pdf
															from facturacion.cabcreditos cab 
															where cab.nrocredito = $creditoC and cab.codsuc = $codsucC";
								
								$queryC1 = $this->db->query($cadenaconsultadetalleC);
								$resultC1 =  $queryC1->Row();
								
								$fraccionamientos[$c]["tipo_fraccionamiento"] = $resultC1->tipo_fraccionamiento;
								$fraccionamientos[$c]["facturaciones_consumo_fraccionadas"] = (integer)$resultC1->facturaciones_consumo_fraccionadas;
								$fraccionamientos[$c]["monto_fraccionado"] =(float) $resultC1->monto_fraccionado;
								$fraccionamientos[$c]["numero_cuota"] = (integer) $resultC1->numero_cuota;								
								$fraccionamientos[$c]["estado"]= $resultC1->estado;
								$fraccionamientos[$c]["fecha_solicitud_fraccionamiento"]= $resultC1->fecha_solicitud_fraccionamiento;
								$fraccionamientos[$c]["link_solicitud_fraccionamiento_pdf"]= $resultC1->link_solicitud_fraccionamiento_pdf;
								
								$cadenasosultacuotaC = "SELECT DISTINCT
														d.nrocuota as nrocuota,
														d.fechavencimiento as fecha_vencimiento,
														ec.descripcion as estado,
														SUM(d.imptotal) as capital,
														sum(0.0) as interes,
														sum(d.imptotal) as importe_total,
														d.fechapago as fecha_pago
														FROM facturacion.detcreditos as d
														INNER JOIN  public.estadocuota as ec ON (d.estadocuota = ec.estadocuota)
														where d.codsuc=$codsucC AND d.nrocredito=$creditoC
														group by d.nrocuota,d.totalcuotas,d.anio,d.mes,d.estadocuota,
														d.fechapago,d.fechavencimiento,ec.descripcion,d.fechapago
														ORDER BY d.nrocuota";
								
								
								$queryC2 = $this->db->query($cadenasosultacuotaC);
								$resultC2 =  $queryC2->result();
								
								$x1=0;
								$cuotasC = [];
								foreach($resultC2 as $rowC2)
								{
									$cuotasC[$x1] = [
									"nrocuota"=> $rowC2->nrocuota,
									"fecha_vencimiento"=> $rowC2->fecha_vencimiento,
									"estado"=> $rowC2->estado,
									"capital"=> (float)$rowC2->capital,								
									"interes"=> (float)$rowC2->interes,
									"importe_total" => (float)$rowC2->importe_total,
									"fecha_pago" => $rowC2->fecha_pago									
									];
									$x1++;
								}
								
								$fraccionamientos[$c]["cuotas"] = $cuotasC;
								$c++;
								
							}
						} */
						
						if(sizeof($fraccionamientos)<=0)
						{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );	
						}
						else
						{
							$this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset_fraccionamiento/$limit_fraccionamiento)+1,
								'total_resultados' => $total_planes,
								'resultados_por_pagina' => $c ,								
								'fraccionamientos' => $fraccionamientos                                         
							], 200);
						}						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
			
			//
			
		}
					
		public function fraccionamiento_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{	
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' );
			
			$offset = $this->post( 'offset' ); 
			$limit  = $this->post( 'limit' );	
			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0; 
			$total_planes=0;			
			$fraccionamientos = [];			
			
			if(isset($usuario) && isset($clave) && isset($offset) && isset($limit))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
			
					if(isset($suministro) && isset($offset) && isset($limit))
					{
						// planes de PENSIONES
						
						$cadenaconsultafinanciamiento = "select codemp, codsuc,nrorefinanciamiento 
														from facturacion.cabrefinanciamiento
														where nroinscripcion = $suministro";
														
						$queryAA = $this->db->query($cadenaconsultafinanciamiento);
						$resultAA =  $queryAA->result();
						
						foreach($resultAA as $row){ $total_planes++;}
						
						$cadenaconsultafinanciamientolimit = "select codemp, codsuc,nrorefinanciamiento 
														from facturacion.cabrefinanciamiento
														where nroinscripcion = $suministro 
														limit $limit offset $offset";
																		
						$query = $this->db->query($cadenaconsultafinanciamientolimit);
						$result =  $query->result();
									
						if ($result)
						{
							foreach($result as $row)
							{
								
								$nrofinanciamiento = $row->nrorefinanciamiento;
								$codsuc = $row->codsuc;
								$codemp = $row->codemp;
								
								$cadenaconsultadetalle = "select cab.codsuc ||'-'|| cab.nrorefinanciamiento as id
															,'PENSIONES' as tipo_fraccionamiento,
											(
												SELECT count(*)	FROM facturacion.cabfacturacion f
														  INNER JOIN facturacion.origen_refinanciamiento o 
														  ON (f.codemp = o.codemp)  
														  AND (f.codsuc = o.codsuc)  
														  AND (f.codciclo = o.codciclo)  
														  AND (f.nrofacturacion = o.nrofacturacion)  
														  AND (f.nroinscripcion = o.nroinscripcion)
														  where o.codemp=cab.codemp 
														  and o.codsuc=cab.codsuc 
														  and o.nrorefinanciamiento=cab.nrorefinanciamiento
											) as facturaciones_consumo_fraccionadas,
											cab.totalrefinanciado as monto_fraccionado,
											(select importe from facturacion.detrefinanciamiento where nrorefinanciamiento = $nrofinanciamiento and codsuc=$codsuc and nrocuota=1) as inicial,
											cab.nrocuotas as numero_cuota,
											cab.cuotames as monto_cuota,
											upper(est.descripcion) as estado,
											cab.fechaemision as fecha_solicitud_fraccionamiento,
											'http://190.116.174.201/e-siincoweb/aguatumbes/consultas/imprimirRefinanciamiento.php?id='||cab.nrorefinanciamiento||'&codsuc='||cab.codsuc as link_solicitud_fraccionamiento_pdf
											from facturacion.cabrefinanciamiento cab 
											left join public.estadorefinanciamiento est on cab.codestadorefinanciamiento = est.codestadorefinanciamiento
											where cab.nrorefinanciamiento =$nrofinanciamiento and cab.codsuc = $codsuc";
											
											
								$query2 = $this->db->query($cadenaconsultadetalle);
								$result2 =  $query2->Row();
								
								$fraccionamientos[$c] = [
									"id"=> $result2->id,
									"tipo_fraccionamiento"=> $result2->tipo_fraccionamiento,
									"facturaciones_consumo_fraccionadas"=> $result2->facturaciones_consumo_fraccionadas,
									"monto_fraccionado"=> (float) $result2->monto_fraccionado,
									"inicial" => (float) $result2->inicial,
									"numero_cuota"=> (integer) $result2->numero_cuota,							
									"monto_cuota"=> (float) $result2->monto_cuota,							
									"estado"=> $result2->estado,
									"fecha_solicitud_fraccionamiento"=> $result2->fecha_solicitud_fraccionamiento,
									"link_solicitud_fraccionamiento_pdf"=> $result2->link_solicitud_fraccionamiento_pdf
								];
								$c++;			
								
							}
							
							$this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $total_planes,
								'resultados_por_pagina' => $c ,								
								'fraccionamientos' => $fraccionamientos                                         
							], 200);							
						}
						else
						{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );	
						}										
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
			
			//
		}			
							
		public function cuotas_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{	
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$financiamiento = $this->post( 'id_frac' );
			
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );		
			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0; 			
			$c1=0; 			
			$cuotas = [];
			
			if(isset($usuario) && isset($clave) && isset($offset) && isset($limit) && isset($financiamiento))
			{	
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
					$cadenaconsultacuota = "SELECT DISTINCT
												d.nrocuota as nrocuota,
												d.fechavencimiento as fecha_vencimiento,
												ec.descripcion as estado,
												SUM(d.importe - d.interes_compensatorio) as capital,
												sum(d.interes_compensatorio) as interes,
												sum(d.importe) as importe_total,
												d.fechapago as fecha_pago
												FROM facturacion.detrefinanciamiento as d
												INNER JOIN  public.estadocuota as ec ON (d.estadocuota = ec.estadocuota)
												where d.codsuc ||'-'|| d.nrorefinanciamiento = '$financiamiento'
												group by d.nrocuota,d.totalcuotas,d.anio,d.mes,d.estadocuota,
												d.fechapago,d.fechavencimiento,ec.descripcion,d.fechapago
												ORDER BY d.nrocuota";
													
					$queryAA = $this->db->query($cadenaconsultacuota);
					$resultAA =  $queryAA->result();
						
					foreach($resultAA as $row){ $c1++;}
						
					$cadenaconsultacuotalimit = "SELECT DISTINCT
												d.nrocuota as nrocuota,
												d.fechavencimiento as fecha_vencimiento,
												ec.descripcion as estado,
												SUM(d.importe - d.interes_compensatorio) as capital,
												sum(d.interes_compensatorio) as interes,
												sum(d.importe) as importe_total,
												d.fechapago as fecha_pago
												FROM facturacion.detrefinanciamiento as d
												INNER JOIN  public.estadocuota as ec ON (d.estadocuota = ec.estadocuota)
												where d.codsuc ||'-'|| d.nrorefinanciamiento = '$financiamiento'
												group by d.nrocuota,d.totalcuotas,d.anio,d.mes,d.estadocuota,
												d.fechapago,d.fechavencimiento,ec.descripcion,d.fechapago
												ORDER BY d.nrocuota
												 limit $limit offset $offset";
																		
					$query = $this->db->query($cadenaconsultacuotalimit);
					$result =  $query->result();
					
					if ($result)
					{
						foreach($result as $row)
						{
							$cuotas[$c] = [
							"nrocuota"=> $row->nrocuota,
							"fecha_vencimiento"=> $row->fecha_vencimiento,
							"estado"=> $row->estado,
							"capital"=> (float)$row->capital,								
							"interes"=> (float)$row->interes,
							"importe_total"=> (float)$row->importe_total,
							"fecha_pago"=> $row->fecha_pago														
							];
							$c++;
						}
							
						$this->response([
							'status' => true,
							'pagina_actual' => (integer)($offset/$limit)+1,
							'total_resultados' => $c1,
							'resultados_por_pagina' => $c ,
							'cuotas' => $cuotas
						], 200);
					}
					else
					{
						$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );
					}					
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
				
			}		
			
		}
	
		public function reclamos_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{				
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$reclamos = [];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
					if(isset($suministro) && isset($offset) && isset($limit))
					{
						
						 $cadenareclamo= "select 
								r.codsuc ||'-'|| r.nroreclamo as numero_reclamo,
								r.nroinscripcion as numero_suministro,
								c.propietario as nombre_propietario,
								r.reclamante as nombre_reclamante,
								cr.descripcion as tipo_reclamo,
								e.descripcion as  estado_reclamo
								from reclamos.reclamos r left join 
								catastro.clientes c on r.codsuc = c.codsuc 
								and r.nroinscripcion = c.nroinscripcion
								left join reclamos.estadoreclamo e on e.codestadoreclamo = r.codestadoreclamo
								left join reclamos.conceptosreclamos cr on r.codconcepto = cr.codconcepto
								where r.nroinscripcion=$suministro ";
								
						$queryAA = $this->db->query($cadenareclamo);
						$resultAA =  $queryAA->result();					
						
						foreach($resultAA as $row){ $c++;}
						
						$cadenareclamolimit= "select 
								r.codsuc ||'-'|| r.nroreclamo as numero_reclamo,
								r.nroinscripcion as numero_suministro,
								c.propietario as nombre_propietario,
								r.reclamante as nombre_reclamante,
								cr.descripcion as tipo_reclamo,
								e.descripcion as  estado_reclamo
								from reclamos.reclamos r left join 
								catastro.clientes c on r.codsuc = c.codsuc 
								and r.nroinscripcion = c.nroinscripcion
								left join reclamos.estadoreclamo e on e.codestadoreclamo = r.codestadoreclamo
								left join reclamos.conceptosreclamos cr on r.codconcepto = cr.codconcepto
								where r.nroinscripcion=$suministro 
								limit $limit offset $offset ";
						
						$query = $this->db->query($cadenareclamolimit);
						$result =  $query->result();						
						
						if ($result)
						{
							foreach($result as $row)
							{
								$reclamos[$c1] = [
								"numero_reclamo"=> $row->numero_reclamo,
								"numero_suministro"=> $row->numero_suministro,
								"nombre_propietario"=> $row->nombre_propietario,
								"nombre_reclamante"=> $row->nombre_reclamante,								
								"tipo_reclamo"=> $row->tipo_reclamo,
								"estado_reclamo" => $row->estado_reclamo
								];
								$c1++;
							}
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1 ,
								'reclamos' => $reclamos                                            
							], 200);
						}
						else{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );					
				}
			}			
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
			
		}
		
		public function detallereclamo_post()
		{
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$nroreclamo = $this->post( 'numero_reclamo' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$detalle_refacturacion = [];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{
					if(isset($nroreclamo))
					{
						$cadenareclamo= "select 
											mr.descripcion as medio_reclamo,
											cr.descripcion as tipo_reclamo,
											u.login || '-' || u.nombres as responsable_atencion,
											r.fechareg as fecha_notificacion_formato_2,
											'SIN DATOS' as link_formato_2,
											(r.fechareg + 30) as fecha_maxima_atencion,
											(now()-r.fechareg) as dias_transcurridos,
											r.glosa as argumento,
											r.reclamante as nombre_reclamante,
											tp.descripcion as parentesco_titular,
											r.telefono as telefono_celular,
											r.email as correo,
											r.fecha_inspeccion as fecha_inspeccion_interna_externa,
											'SIN DATOS ' as link_acta_inspeccion_interna,
											'SIN DATOS ' as link_acta_inspeccion_externa,
											r.fechaconciliacion as fecha_conciliacion,
											'SIN DATOS' as link_acta_conciliacion,
											r.fecha_notificacion as fecha_notificacion_resolucion,
											'SIN DATOS ' as link_resolucion,
											'SIN DATOS ' as link_cargo_notificacion_resolucion,
											rec.fecha_citacion as fecha_presentacion_reconsideracion,
											'SIN DATOS ' as link_recurso_reconsideracion,
											rec.fecha_notificacion as fecha_notificacion_resolucion_reconsideracion,
											'SIN DATOS' as link_resolucion_reconsideracion
											from reclamos.reclamos r left join 
											catastro.clientes c on r.codsuc = c.codsuc 
											and r.nroinscripcion = c.nroinscripcion
											left join reclamos.estadoreclamo e on e.codestadoreclamo = r.codestadoreclamo
											left join reclamos.conceptosreclamos cr on r.codconcepto = cr.codconcepto
											left join reclamos.medioreclamo mr on mr.codmedio = r.codmedio
											left join seguridad.usuarios u on u.codusu = r.creador
											left join public.tipoparentesco tp on tp.codtipoparentesco = r.codtipoparentesco
											left join reclamos.reconsideracion rec on  rec.codsuc = r.codsuc and rec.nroreclamo = r.nroreclamo
											where r.codsuc ||'-'||r.nroreclamo= '$nroreclamo'";
						
						$query = $this->db->query($cadenareclamo);
						$result =  $query->result();
						$result =  $query->row();

						if ($result)
						{

							$cadenarefacturacion="select 
													r.anio as anio,
													r.mes as mes,
													r.seriedocumento ||'-'|| r.nrodocumento as numero_recibo,
													(select consumo from facturacion.cabfacturacion where nrodocumento=r.nrodocumento) as consumo_facturado,
													sum(imporiginal) as monto_inicial,
													'SIN DATOS' as link_recibo_inicial,
													r.consumo as consumo_rebajado,
													sum(imprebajado) as monto_rebajado,
													'SIN DATOS' as link_recibo_actualizado
													from facturacion.detrebajas r
													where r.nrorebaja ||'-'|| r.codsuc in (select cr.nrorebaja ||'-'||cr.codsuc 
													from facturacion.cabrebajas  cr where cr.codsuc ||'-'|| cr.nroreclamo = '$nroreclamo')
													group by r.anio,r.mes,r.seriedocumento,r.nrodocumento,r.consumo";
							$j=0;
							
							$queryBB = $this->db->query($cadenarefacturacion);
							$resultBB =  $queryBB->result();
							
							foreach($resultBB as $row)
							{
								$detalle_refacturacion[$j] = [
								"anio"=>  (integer)$row->anio,
								"mes"=>  (integer)$row->mes,
								"numero_recibo"=>  $row->numero_recibo,
								"consumo_facturado"=> (float) $row->consumo_facturado,								
								"monto_inicial"=>  (float)$row->monto_inicial,
								"link_recibo_inicial" =>  $row->link_recibo_inicial,
								"consumo_rebajado" =>  (float)$row->consumo_rebajado,
								"monto_rebajado" => (float)$row->monto_rebajado,
								"link_recibo_actualizado" =>  $row->link_recibo_actualizado
								];
								$j++;
							}
					
							 $this->response([								
								"medio_reclamo"=> $result->medio_reclamo,
								"tipo_reclamo"=> $result->tipo_reclamo,
								"responsable_atencion"=> $result->responsable_atencion,
								"fecha_notificacion_formato_2"=> $result->fecha_notificacion_formato_2,								
								"link_formato_2"=> $result->link_formato_2,
								"fecha_maxima_atencion" => $result->fecha_maxima_atencion,
								"dias_transcurridos" => $result->dias_transcurridos, 
								"argumento" => $result->argumento, 
								"nombre_reclamante" => $result->nombre_reclamante, 
								"parentesco_titular" => $result->parentesco_titular, 
								"telefono_celular" => $result->telefono_celular, 
								"correo" => $result->correo, 
								"fecha_inspeccion_interna_externa" => $result->fecha_inspeccion_interna_externa, 
								"link_acta_inspeccion_interna" => $result->link_acta_inspeccion_interna, 
								"link_acta_inspeccion_externa" => $result->link_acta_inspeccion_externa, 
								"fecha_conciliacion" => $result->fecha_conciliacion, 
								"link_acta_conciliacion" => $result->link_acta_conciliacion, 
								"fecha_notificacion_resolucion" => $result->fecha_notificacion_resolucion, 
								"link_resolucion" => $result->link_resolucion, 
								"link_cargo_notificacion_resolucion" => $result->link_cargo_notificacion_resolucion, 
								"fecha_notificacion_resolucion_reconsideracion" => $result->fecha_notificacion_resolucion_reconsideracion, 
								"link_resolucion_reconsideracion" => $result->link_resolucion_reconsideracion,
								"detalle_refacturacion" => $detalle_refacturacion
							], 200);
						}
						else{
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );
						}						
					}
					else
					{
						$this->response( [
							'status' => false,
							'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
							], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}			
			
		}
		
		public function titularidad_post()
		{
			
			if (empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW']))
			{				
				//$this->output->set_status_header(401);
				//header('WWW-Authenticate: Basic realm="API SUNASS AGUA TUMBES"');
				//exit('Es requerida una autenticación');
				
				$this->response( [
						'status' => false,
						'mensaje' => 'Es requerida una Autenticación'
						], 401 );
			}
			
			$suministro = $this->post( 'suministro' ); 
			$offset = $this->post( 'offset' ); 
			$limit = $this->post( 'limit' );			
			$usuario = $_SERVER['PHP_AUTH_USER'] ;
			$clave = $_SERVER['PHP_AUTH_PW'];
			$c=0;$c1=0;
			$modificaciones_titularidad = [];
			
			if(isset($usuario) && isset($clave))
			{
				if($usuario=='ws.at.sunass' && $clave=='sun@ss@#|01')
				{			
			
					if(isset($suministro) && isset($offset) && isset($limit))
					{					
						
						$cadenacambios = "select valorultimo as nombre_titular_anterior,
										valoractual as nombre_titular_actual,
										fechacontrol as fecha_solicitud,
										fechacontrol as fecha_cambio,
										'SIN DATOS' as link_solicitud_pdf
										from catastro.modificaciones 
										where campo='propietario' and nroinscripcion=$suministro";
														
						$queryAA = $this->db->query($cadenacambios);
						$resultAA =  $queryAA->result();
						foreach($resultAA as $row){ $c++;}	
						
						$cadenacambiospagina = "select valorultimo as nombre_titular_anterior,
										valoractual as nombre_titular_actual,
										fechacontrol as fecha_solicitud,
										fechacontrol as fecha_cambio,
										'SIN DATOS' as link_solicitud_pdf
										from catastro.modificaciones 
										where campo='propietario' and nroinscripcion=$suministro
										 limit $limit offset $offset ";
								
						
						$query3 = $this->db->query($cadenacambiospagina);
						$result3 =  $query3->result();
																		
						if ($result3)
						{
								foreach($result3 as $row){					
								$modificaciones_titularidad[$c1] = [
								"nombre_titular_anterior"=> $row->nombre_titular_anterior,
								"nombre_titular_actual"=> $row->nombre_titular_actual,
								"fecha_solicitud"=> $row->fecha_solicitud,
								"fecha_cambio"=> $row->fecha_cambio,
								"link_solicitud_pdf"=> $row->link_solicitud_pdf
								];
								$c1++;
							}	
							
							 $this->response([
								'status' => true,
								'pagina_actual' => (integer)($offset/$limit)+1,
								'total_resultados' => $c,
								'resultados_por_pagina' => $c1 ,
								'modificaciones_titularidad' => $modificaciones_titularidad                                            
							], 200);
						}
						else{					
							$this->response( [
							'status' => false,
							'mensaje' => 'Los parámetros proporcionados no han generado algun resultado'
							], 404 );					
						}			
						
					}
					else
					{
						$this->response( [
						'status' => false,
						'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
						], 400 );
					}
				}
				else
				{
					$this->response( [
						'status' => false,
						'mensaje' => 'Usuario o clave incorrectas'
						], 400 );
				}
			}
			else
			{
				$this->response( [
					'status' => false,
					'mensaje' => 'No se han proporcionado todos los parámetros necesarios'
					], 400 );
			}
		}	
		
   }  
	
 
























	